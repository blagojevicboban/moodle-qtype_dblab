<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Translation of relational algebra to SQLite.
 *
 * The same translation as filter_dblab/engine/relalg, so a change there belongs here too.
 *
 * @package    qtype_dblab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_dblab\local;

/**
 * Parser of relational algebra expressions and their translation to one SQLite query.
 *
 * @package    qtype_dblab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class relalg {
    /** @var int Longest expression, in characters. */
    private const MAX_TEXT = 4000;

    /** @var int Longest translation, in bytes. */
    private const MAX_SQL = 100000;

    /** @var string[] Operator signs. */
    private const SYMBOLS = [
        'σ' => 'select', 'π' => 'project', 'ρ' => 'rename', '⋈' => 'join', '⨝' => 'join', '×' => 'times',
        '∪' => 'union', '∩' => 'intersect', '−' => 'minus', '-' => 'minus', '÷' => 'divide',
    ];

    /** @var string[] Operator words. */
    private const WORDS = [
        'select' => 'select', 'project' => 'project', 'rename' => 'rename', 'join' => 'join', 'times' => 'times',
        'cross' => 'times', 'union' => 'union', 'intersect' => 'intersect', 'minus' => 'minus', 'divide' => 'divide',
    ];

    /** @var string[] Set operators in SQL. */
    private const SET_SQL = ['union' => 'UNION', 'intersect' => 'INTERSECT', 'minus' => 'EXCEPT'];

    /** @var string[] Words allowed in a condition. */
    private const CONDITION_WORDS = ['AND', 'OR', 'NOT', 'IS', 'NULL', 'LIKE', 'IN', 'BETWEEN', 'TRUE', 'FALSE', 'ESCAPE'];

    /** @var string[] Mathematical signs allowed in a condition. */
    private const CONDITION_SIGNS = ['∧' => 'AND', '∨' => 'OR', '¬' => 'NOT', '≠' => '<>', '≤' => '<=', '≥' => '>='];

    /** @var string[] Opening quotes and their closing ones. */
    private const QUOTES = ["'" => "'", '"' => '"', '‘' => '’', '“' => '”'];

    /** @var string Pattern of a name. */
    private const NAME = '[\p{L}_][\p{L}\p{N}_]*';

    /** @var array Tokens being parsed. */
    private array $tokens = [];

    /** @var int Position in the tokens. */
    private int $pos = 0;

    /** @var array Relations by lower case name. */
    private array $schema = [];

    /** @var int Last column alias. */
    private int $columns = 0;

    /** @var int Last table alias. */
    private int $aliases = 0;

    /**
     * Translate the last expression of a script to SQL.
     *
     * @param string $text Expressions separated by semicolons
     * @param array $schema Relations by lower case name, each {name: string, columns: string[]}
     * @return string One query
     * @throws relalg_exception
     */
    public static function to_sql(string $text, array $schema): string {
        if (!mb_check_encoding($text, 'UTF-8') || mb_strlen($text) > self::MAX_TEXT) {
            throw new relalg_exception('toolong');
        }
        $parser = new self();
        $parser->schema = $schema;
        $parser->tokens = self::lex(mb_str_split($text));
        $expressions = [];
        while ($parser->pos < count($parser->tokens)) {
            if ($parser->peek()['type'] === ';') {
                $parser->pos++;
                continue;
            }
            $expressions[] = $parser->expression();
            if ($parser->pos < count($parser->tokens)) {
                $parser->expect(';');
            }
        }
        if (!$expressions) {
            throw new relalg_exception('empty');
        }
        // Every expression has to be correct; the last one is the answer.
        $sql = '';
        foreach ($expressions as $expression) {
            $sql = $parser->translate($expression);
        }
        return $sql;
    }

    /**
     * Read a quoted text which starts at the given position.
     *
     * @param string[] $chars Characters
     * @param int $start Position of the opening quote
     * @return array{0: string, 1: int} Unquoted value and the position after the closing quote
     */
    private static function read_quoted(array $chars, int $start): array {
        $close = self::QUOTES[$chars[$start]];
        $value = '';
        for ($i = $start + 1; $i < count($chars); $i++) {
            if ($chars[$i] === $close) {
                if (($chars[$i + 1] ?? '') !== $close) {
                    return [$value, $i + 1];
                }
                $i++;
            }
            $value .= $chars[$i];
        }
        throw new relalg_exception('syntax', implode('', array_slice($chars, $start)));
    }

    /**
     * Match a pattern at a character position.
     *
     * @param string[] $chars Characters
     * @param int $i Position
     * @param string $pattern Pattern without delimiters
     * @return string|null Matched text
     */
    private static function at(array $chars, int $i, string $pattern): ?string {
        $rest = implode('', array_slice($chars, $i));
        return preg_match('/^(?:' . $pattern . ')/u', $rest, $match) ? $match[0] : null;
    }

    /**
     * Split an expression into tokens. The content of [ ] or { } is one token.
     *
     * @param string[] $chars Characters
     * @return array
     */
    private static function lex(array $chars): array {
        $tokens = [];
        $count = count($chars);
        $i = 0;
        while ($i < $count) {
            $ch = $chars[$i];
            if (preg_match('/^\s$/u', $ch)) {
                $i++;
            } else if ($ch === '-' && ($chars[$i + 1] ?? '') === '-') {
                while ($i < $count && $chars[$i] !== "\n") {
                    $i++;
                }
            } else if ($ch === '[' || $ch === '{') {
                $close = $ch === '[' ? ']' : '}';
                $depth = 1;
                $j = $i + 1;
                while ($j < $count && $depth) {
                    if (isset(self::QUOTES[$chars[$j]])) {
                        $j = self::read_quoted($chars, $j)[1];
                        continue;
                    }
                    $depth += $chars[$j] === $ch ? 1 : 0;
                    $depth -= $chars[$j] === $close ? 1 : 0;
                    $j++;
                }
                if ($depth) {
                    throw new relalg_exception('syntax', implode('', array_slice($chars, $i)));
                }
                $tokens[] = ['type' => 'arg', 'value' => trim(implode('', array_slice($chars, $i + 1, $j - $i - 2)))];
                $i = $j;
            } else if ($ch === '(' || $ch === ')' || $ch === ';') {
                $tokens[] = ['type' => $ch, 'value' => $ch];
                $i++;
            } else if (isset(self::SYMBOLS[$ch])) {
                $tokens[] = ['type' => 'op', 'value' => self::SYMBOLS[$ch], 'text' => $ch];
                $i++;
                // The subscript sign of σ_{...} carries no meaning.
                if (($chars[$i] ?? '') === '_' && in_array($chars[$i + 1] ?? '', ['{', '['], true)) {
                    $i++;
                }
            } else {
                $word = self::at($chars, $i, self::NAME);
                if ($word === null) {
                    throw new relalg_exception('syntax', $ch);
                }
                $op = self::WORDS[mb_strtolower($word)] ?? null;
                $tokens[] = ['type' => $op === null ? 'name' : 'op', 'value' => $op ?? $word, 'text' => $word];
                $i += mb_strlen($word);
            }
        }
        return $tokens;
    }

    /**
     * The current token.
     *
     * @return array
     */
    private function peek(): array {
        return $this->tokens[$this->pos] ?? ['type' => 'end', 'value' => ''];
    }

    /**
     * Whether the current token is one of the operators.
     *
     * @param string ...$ops Operators
     * @return bool
     */
    private function is_op(string ...$ops): bool {
        $token = $this->peek();
        return $token['type'] === 'op' && in_array($token['value'], $ops, true);
    }

    /**
     * Take a token of the given type.
     *
     * @param string $type Token type
     * @return array
     */
    private function expect(string $type): array {
        $token = $this->peek();
        if ($token['type'] !== $type) {
            throw new relalg_exception('syntax', (string) (($token['text'] ?? $token['value']) ?: '…'));
        }
        $this->pos++;
        return $token;
    }

    /**
     * Parse ∪ and −, which bind least.
     *
     * @return array Syntax tree
     */
    private function expression(): array {
        $left = $this->intersection();
        while ($this->is_op('union', 'minus')) {
            $op = $this->tokens[$this->pos++]['value'];
            $left = ['op' => $op, 'children' => [$left, $this->intersection()]];
        }
        return $left;
    }

    /**
     * Parse ∩.
     *
     * @return array Syntax tree
     */
    private function intersection(): array {
        $left = $this->product();
        while ($this->is_op('intersect')) {
            $this->pos++;
            $left = ['op' => 'intersect', 'children' => [$left, $this->product()]];
        }
        return $left;
    }

    /**
     * Parse joins, products and division.
     *
     * @return array Syntax tree
     */
    private function product(): array {
        $left = $this->primary();
        while ($this->is_op('join', 'times', 'divide')) {
            $op = $this->tokens[$this->pos++]['value'];
            $arg = null;
            if ($op === 'join' && $this->peek()['type'] === 'arg') {
                $arg = $this->tokens[$this->pos++]['value'];
            }
            $left = ['op' => $op, 'arg' => $arg, 'children' => [$left, $this->primary()]];
        }
        return $left;
    }

    /**
     * Parse a relation, parentheses or a unary operator.
     *
     * @return array Syntax tree
     */
    private function primary(): array {
        if ($this->peek()['type'] === '(') {
            $this->pos++;
            $inner = $this->expression();
            $this->expect(')');
            return $inner;
        }
        if ($this->is_op('select', 'project', 'rename') && ($this->tokens[$this->pos + 1]['type'] ?? '') === 'arg') {
            $op = $this->tokens[$this->pos++]['value'];
            $arg = $this->expect('arg')['value'];
            $this->expect('(');
            $child = $this->expression();
            $this->expect(')');
            return ['op' => $op, 'arg' => $arg, 'children' => [$child]];
        }
        return ['op' => 'relation', 'name' => $this->expect('name')['value'], 'children' => []];
    }

    /**
     * Translate one syntax tree. Relations are sets, so duplicates never appear.
     *
     * @param array $tree Syntax tree
     * @return string SQL
     */
    private function translate(array $tree): string {
        $this->columns = 0;
        $this->aliases = 0;
        $root = $this->build($tree);
        $names = [];
        $used = [];
        $select = [];
        foreach ($root['attrs'] as $attr) {
            $same = array_filter($root['attrs'], fn($a) => mb_strtolower($a['name']) === mb_strtolower($attr['name']));
            $base = count($same) > 1 ? $attr['quals'][0] . '.' . $attr['name'] : $attr['name'];
            $name = $base;
            for ($i = 2; isset($used[mb_strtolower($name)]); $i++) {
                $name = $base . '_' . $i;
            }
            $used[mb_strtolower($name)] = true;
            $select[] = $attr['col'] . ' AS ' . self::quote_name($name);
        }
        return 'SELECT ' . implode(', ', $select) . ' FROM (' . $root['sql'] . ') AS result';
    }

    /**
     * Quote an identifier.
     *
     * @param string $name Identifier
     * @return string
     */
    private static function quote_name(string $name): string {
        return '"' . str_replace('"', '""', $name) . '"';
    }

    /**
     * A node as a subquery with a fresh alias.
     *
     * @param array $node Translated node
     * @return string
     */
    private function from(array $node): string {
        return '(' . $node['sql'] . ') AS t' . (++$this->aliases);
    }

    /**
     * Column aliases of attributes.
     *
     * @param array $attrs Attributes
     * @return string
     */
    private static function column_list(array $attrs): string {
        return implode(', ', array_column($attrs, 'col'));
    }

    /**
     * Refuse two attributes with the same qualified name.
     *
     * @param array $attrs Attributes
     * @return array The attributes
     */
    private static function distinct_names(array $attrs): array {
        $seen = [];
        foreach ($attrs as $attr) {
            foreach ($attr['quals'] as $qualifier) {
                $key = mb_strtolower($qualifier . '.' . $attr['name']);
                if (isset($seen[$key])) {
                    throw new relalg_exception('duplicate', $qualifier . '.' . $attr['name']);
                }
                $seen[$key] = true;
            }
        }
        return $attrs;
    }

    /**
     * Build the query of a node.
     *
     * @param array $tree Syntax tree
     * @return array{sql: string, attrs: array}
     */
    private function build(array $tree): array {
        $nodes = array_map(fn($child) => $this->build($child), $tree['children']);
        $left = $nodes[0] ?? null;
        $right = $nodes[1] ?? null;
        $op = $tree['op'];
        if ($op === 'relation') {
            $relation = $this->schema[mb_strtolower($tree['name'])] ?? null;
            if ($relation === null) {
                throw new relalg_exception('unknownrel', $tree['name']);
            }
            $attrs = [];
            $select = [];
            foreach ($relation['columns'] as $name) {
                $col = 'c' . (++$this->columns);
                $attrs[] = ['name' => $name, 'quals' => [$relation['name']], 'col' => $col];
                $select[] = self::quote_name($name) . ' AS ' . $col;
            }
            $sql = 'SELECT DISTINCT ' . implode(', ', $select) . ' FROM ' . self::quote_name($relation['name']);
        } else if ($op === 'select') {
            $attrs = $left['attrs'];
            $sql = 'SELECT * FROM ' . $this->from($left) . ' WHERE ' . self::condition_sql($tree['arg'], $attrs);
        } else if ($op === 'project') {
            $attrs = array_map(
                fn($reference) => $left['attrs'][self::find_attribute($left['attrs'], $reference)],
                self::split_list($tree['arg'])
            );
            if (!$attrs || count(array_unique(array_column($attrs, 'col'))) !== count($attrs)) {
                throw new relalg_exception('duplicate', $tree['arg']);
            }
            $sql = 'SELECT DISTINCT ' . self::column_list($attrs) . ' FROM ' . $this->from($left);
        } else if ($op === 'rename') {
            $attrs = self::distinct_names(self::renamed($tree['arg'], $left['attrs']));
            $sql = $left['sql'];
        } else if ($op === 'times' || ($op === 'join' && $tree['arg'] !== null)) {
            $attrs = self::distinct_names(array_merge($left['attrs'], $right['attrs']));
            $where = $op === 'join' ? ' WHERE ' . self::condition_sql($tree['arg'], $attrs) : '';
            $sql = 'SELECT * FROM ' . $this->from($left) . ', ' . $this->from($right) . $where;
        } else if ($op === 'join') {
            [$attrs, $where] = self::natural_join($left['attrs'], $right['attrs']);
            $sql = 'SELECT ' . self::column_list($attrs) . ' FROM ' . $this->from($left) . ', ' . $this->from($right) . $where;
        } else if ($op === 'divide') {
            [$attrs, $sql] = $this->divide($left, $right);
        } else {
            if (count($left['attrs']) !== count($right['attrs'])) {
                throw new relalg_exception('degree', count($left['attrs']) . ' ≠ ' . count($right['attrs']));
            }
            $attrs = $left['attrs'];
            $sql = 'SELECT ' . self::column_list($left['attrs']) . ' FROM ' . $this->from($left) . ' ' . self::SET_SQL[$op]
                . ' SELECT ' . self::column_list($right['attrs']) . ' FROM ' . $this->from($right);
        }
        if (strlen($sql) > self::MAX_SQL) {
            throw new relalg_exception('toolong');
        }
        return ['sql' => $sql, 'attrs' => array_values($attrs)];
    }

    /**
     * Attributes and condition of a natural join.
     *
     * @param array $left Attributes of the left side
     * @param array $right Attributes of the right side
     * @return array{0: array, 1: string}
     */
    private static function natural_join(array $left, array $right): array {
        $attrs = $left;
        $rest = [];
        $pairs = [];
        foreach ($right as $attr) {
            $same = array_keys(array_filter($attrs, fn($a) => mb_strtolower($a['name']) === mb_strtolower($attr['name'])));
            if (count($same) > 1 || ($same && isset($pairs[$attrs[$same[0]]['col']]))) {
                throw new relalg_exception('ambiguous', $attr['name']);
            }
            if ($same) {
                $pairs[$attrs[$same[0]]['col']] = $attrs[$same[0]]['col'] . ' = ' . $attr['col'];
                $attrs[$same[0]]['quals'] = array_merge($attrs[$same[0]]['quals'], $attr['quals']);
            } else {
                $rest[] = $attr;
            }
        }
        $where = $pairs ? ' WHERE ' . implode(' AND ', $pairs) : '';
        return [self::distinct_names(array_merge($attrs, $rest)), $where];
    }

    /**
     * Attributes and query of a division.
     *
     * @param array $left Dividend
     * @param array $right Divisor
     * @return array{0: array, 1: string}
     */
    private function divide(array $left, array $right): array {
        $divisor = [];
        foreach ($right['attrs'] as $b) {
            $found = array_values(array_filter(
                $left['attrs'],
                fn($a) => mb_strtolower($a['name']) === mb_strtolower($b['name'])
            ));
            if (count($found) !== 1) {
                throw new relalg_exception('division', $b['name']);
            }
            $divisor[] = [$found[0], $b];
        }
        $used = array_map(fn($pair) => $pair[0]['col'], $divisor);
        $attrs = array_values(array_filter($left['attrs'], fn($a) => !in_array($a['col'], $used, true)));
        if (!$attrs || count($attrs) + count($divisor) !== count($left['attrs'])) {
            throw new relalg_exception('division', implode(', ', array_column($right['attrs'], 'name')));
        }
        // The quotient: values for which no row of the divisor is missing from the dividend.
        $outer = 't' . (++$this->aliases);
        $inner = 't' . (++$this->aliases);
        $probe = 't' . (++$this->aliases);
        $match = array_merge(
            array_map(fn($a) => "{$probe}.{$a['col']} IS {$outer}.{$a['col']}", $attrs),
            array_map(fn($p) => "{$probe}.{$p[0]['col']} IS {$inner}.{$p[1]['col']}", $divisor)
        );
        $sql = 'SELECT DISTINCT ' . self::column_list($attrs) . " FROM ({$left['sql']}) AS {$outer} WHERE NOT EXISTS ("
            . "SELECT 1 FROM ({$right['sql']}) AS {$inner} WHERE NOT EXISTS ("
            . "SELECT 1 FROM ({$left['sql']}) AS {$probe} WHERE " . implode(' AND ', $match) . '))';
        return [$attrs, $sql];
    }

    /**
     * Split a comma separated list.
     *
     * @param string $text List
     * @return string[]
     */
    private static function split_list(string $text): array {
        return array_values(array_filter(array_map('trim', explode(',', $text)), fn($part) => $part !== ''));
    }

    /**
     * Find the one attribute meant by a name, which may be qualified by a relation.
     *
     * @param array $attrs Attributes
     * @param string $reference Name or Relation.name
     * @return int Index of the attribute
     */
    private static function find_attribute(array $attrs, string $reference): int {
        $parts = explode('.', $reference);
        $name = mb_strtolower((string) array_pop($parts));
        $qualifier = $parts ? mb_strtolower($parts[0]) : null;
        $found = array_keys(array_filter($attrs, function ($a) use ($name, $qualifier) {
            return mb_strtolower($a['name']) === $name
                && ($qualifier === null || in_array($qualifier, array_map('mb_strtolower', $a['quals']), true));
        }));
        if (count($found) !== 1) {
            throw new relalg_exception($found ? 'ambiguous' : 'unknownattr', $reference);
        }
        return $found[0];
    }

    /**
     * Apply ρ: S, S(a, b) or a -> b, c -> d.
     *
     * @param string $arg Argument of ρ
     * @param array $attrs Attributes of the operand
     * @return array Renamed attributes
     */
    private static function renamed(string $arg, array $attrs): array {
        $plain = '/^' . self::NAME . '$/u';
        if (preg_match('/^(' . self::NAME . ')\s*(?:\((.*)\))?$/su', $arg, $full)) {
            $names = isset($full[2]) ? self::split_list($full[2]) : array_column($attrs, 'name');
            if (count($names) !== count($attrs) || count(preg_grep($plain, $names)) !== count($names)) {
                throw new relalg_exception('rename', $arg);
            }
            foreach ($attrs as $i => $attr) {
                $attrs[$i] = ['name' => $names[$i], 'quals' => [$full[1]], 'col' => $attr['col']];
            }
            return $attrs;
        }
        $result = $attrs;
        foreach (self::split_list($arg) as $pair) {
            $sides = array_map('trim', preg_split('/->|→/u', $pair));
            if (count($sides) !== 2 || !preg_match($plain, $sides[1])) {
                throw new relalg_exception('rename', $pair);
            }
            $index = self::find_attribute($attrs, $sides[0]);
            $result[$index]['name'] = $sides[1];
        }
        return $result;
    }

    /**
     * Translate a condition, allowing only comparisons, logic, arithmetic and constants.
     *
     * @param string $text Condition
     * @param array $attrs Attributes it may use
     * @return string SQL
     */
    private static function condition_sql(string $text, array $attrs): string {
        $chars = mb_str_split($text);
        $sql = [];
        $references = [];
        $depth = 0;
        $afterattribute = false;
        $i = 0;
        while ($i < count($chars)) {
            $ch = $chars[$i];
            if (preg_match('/^\s$/u', $ch)) {
                $i++;
                continue;
            }
            $isattribute = false;
            if (isset(self::QUOTES[$ch])) {
                [$value, $i] = self::read_quoted($chars, $i);
                $sql[] = "'" . str_replace("'", "''", $value) . "'";
            } else if (isset(self::CONDITION_SIGNS[$ch])) {
                $sql[] = self::CONDITION_SIGNS[$ch];
                $i++;
            } else if (($found = self::at($chars, $i, '[0-9]+(\.[0-9]+)?')) !== null) {
                $sql[] = $found;
                $i += strlen($found);
            } else if (($found = self::at($chars, $i, self::NAME . '(\.' . self::NAME . ')?')) !== null) {
                $upper = mb_strtoupper($found);
                if (in_array($upper, self::CONDITION_WORDS, true)) {
                    $sql[] = $upper;
                } else {
                    // Resolved after the whole condition has been read.
                    $references[count($sql)] = $found;
                    $sql[] = $found;
                    $isattribute = true;
                }
                $i += mb_strlen($found);
            } else if (($found = self::at($chars, $i, '<=|>=|<>|!=|\|\||[=<>+\-*\/%(),]')) !== null) {
                if ($found === '(') {
                    $depth++;
                    // Functions are not part of the algebra.
                    if ($afterattribute) {
                        throw new relalg_exception('condition', '(');
                    }
                } else if ($found === ')' && --$depth < 0) {
                    throw new relalg_exception('condition', ')');
                }
                $sql[] = $found;
                $i += strlen($found);
            } else {
                throw new relalg_exception('condition', $ch);
            }
            $afterattribute = $isattribute;
        }
        if ($depth || !$sql) {
            throw new relalg_exception('condition', $text);
        }
        foreach ($references as $position => $reference) {
            $sql[$position] = $attrs[self::find_attribute($attrs, $reference)]['col'];
        }
        return implode(' ', $sql);
    }
}
