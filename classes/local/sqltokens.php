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
 * SQL tokenizer for server-side safety and constraint checks.
 *
 * @package    qtype_dblab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_dblab\local;

/**
 * Lightweight SQLite tokenizer that skips comments and string literals accurately.
 *
 * @package    qtype_dblab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class sqltokens {
    /** @var string[] Pragma names allowed inside student SQL. */
    private const ALLOWED_PRAGMAS = ['TABLE_INFO', 'FOREIGN_KEY_LIST', 'INDEX_LIST'];

    /** @var string[] Keywords unconditionally forbidden in student SQL. */
    private const FORBIDDEN_KEYWORDS = ['ATTACH', 'DETACH', 'LOAD_EXTENSION', 'READFILE', 'WRITEFILE'];

    /**
     * Tokenize SQL into typed tokens: word, string, ident, number, symbol.
     *
     * @param string $sql
     * @return array<int, array{type: string, value: string, upper: string}>
     */
    public static function tokenize(string $sql): array {
        $tokens = [];
        $len = strlen($sql);
        $i = 0;
        while ($i < $len) {
            $ch = $sql[$i];
            if (ctype_space($ch)) {
                $i++;
                continue;
            }
            if ($ch === '-' && $i + 1 < $len && $sql[$i + 1] === '-') {
                $nl = strpos($sql, "\n", $i + 2);
                $i = ($nl === false) ? $len : $nl + 1;
                continue;
            }
            if ($ch === '/' && $i + 1 < $len && $sql[$i + 1] === '*') {
                $end = strpos($sql, '*/', $i + 2);
                $i = ($end === false) ? $len : $end + 2;
                continue;
            }
            if ($ch === "'" || $ch === '"' || $ch === chr(96)) {
                $quote = $ch;
                $start = $i++;
                while ($i < $len) {
                    if ($sql[$i] === $quote) {
                        if ($i + 1 < $len && $sql[$i + 1] === $quote) {
                            $i += 2;
                            continue;
                        }
                        $i++;
                        break;
                    }
                    $i++;
                }
                $raw = substr($sql, $start, $i - $start);
                $tokens[] = ['type' => $quote === "'" ? 'string' : 'ident', 'value' => $raw, 'upper' => strtoupper($raw)];
                continue;
            }
            if (ctype_alpha($ch) || $ch === '_') {
                $start = $i++;
                while ($i < $len && (ctype_alnum($sql[$i]) || $sql[$i] === '_')) {
                    $i++;
                }
                $raw = substr($sql, $start, $i - $start);
                $tokens[] = ['type' => 'word', 'value' => $raw, 'upper' => strtoupper($raw)];
                continue;
            }
            if (ctype_digit($ch)) {
                $start = $i++;
                while ($i < $len && (ctype_digit($sql[$i]) || $sql[$i] === '.')) {
                    $i++;
                }
                $raw = substr($sql, $start, $i - $start);
                $tokens[] = ['type' => 'number', 'value' => $raw, 'upper' => $raw];
                continue;
            }
            $tokens[] = ['type' => 'symbol', 'value' => $ch, 'upper' => $ch];
            $i++;
        }
        return $tokens;
    }

    /**
     * Check whether student SQL uses any forbidden SQLite construct.
     *
     * @param string $sql
     * @return string|null First violation message, or null when clean
     */
    public static function find_forbidden(string $sql): ?string {
        $tokens = self::tokenize($sql);
        $count = count($tokens);
        for ($i = 0; $i < $count; $i++) {
            $t = $tokens[$i];
            if ($t['type'] !== 'word') {
                continue;
            }
            if (in_array($t['upper'], self::FORBIDDEN_KEYWORDS, true)) {
                return $t['upper'];
            }
            if ($t['upper'] === 'VACUUM' && $i + 1 < $count && $tokens[$i + 1]['upper'] === 'INTO') {
                return 'VACUUM INTO';
            }
            if ($t['upper'] === 'PRAGMA') {
                $next = $tokens[$i + 1]['upper'] ?? '';
                if (!in_array($next, self::ALLOWED_PRAGMAS, true)) {
                    return 'PRAGMA ' . $next;
                }
            }
        }
        return null;
    }

    /**
     * Check required clauses and forbidden keywords over tokenized SQL (ignores strings & comments).
     *
     * @param string $sql
     * @param string[] $required Required phrases (e.g. "WHERE", "GROUP BY", "JOIN", "SUBQUERY")
     * @param string[] $forbidden Forbidden phrases (e.g. "SELECT *", "LIMIT")
     * @return string[] List of failed constraint descriptions (empty when all pass)
     */
    public static function check_constraints(string $sql, array $required = [], array $forbidden = []): array {
        $tokens = self::tokenize($sql);
        $words = [];
        foreach ($tokens as $t) {
            if ($t['type'] === 'word' || ($t['type'] === 'symbol' && $t['value'] === '*')) {
                $words[] = $t['upper'];
            }
        }
        $joined = ' ' . implode(' ', $words) . ' ';
        $failures = [];

        foreach ($required as $req) {
            $norm = strtoupper(trim((string) $req));
            if ($norm === '') {
                continue;
            }
            if ($norm === 'SUBQUERY') {
                $selects = count(array_keys($words, 'SELECT', true));
                if ($selects < 2) {
                    $failures[] = 'missing:SUBQUERY';
                }
                continue;
            }
            if (strpos($joined, ' ' . $norm . ' ') === false) {
                $failures[] = 'missing:' . $norm;
            }
        }

        foreach ($forbidden as $forb) {
            $norm = strtoupper(trim((string) $forb));
            if ($norm === '') {
                continue;
            }
            if (strpos($joined, ' ' . $norm . ' ') !== false) {
                $failures[] = 'forbidden:' . $norm;
            }
        }

        return $failures;
    }

    /**
     * Split SQL text into individual statements on top-level semicolons.
     *
     * @param string $sql
     * @return string[]
     */
    public static function split_statements(string $sql): array {
        $stmts = [];
        $len = strlen($sql);
        $start = 0;
        $i = 0;
        while ($i < $len) {
            $ch = $sql[$i];
            if ($ch === '-' && $i + 1 < $len && $sql[$i + 1] === '-') {
                $nl = strpos($sql, "\n", $i + 2);
                $i = ($nl === false) ? $len : $nl + 1;
                continue;
            }
            if ($ch === '/' && $i + 1 < $len && $sql[$i + 1] === '*') {
                $end = strpos($sql, '*/', $i + 2);
                $i = ($end === false) ? $len : $end + 2;
                continue;
            }
            if ($ch === "'" || $ch === '"' || $ch === chr(96)) {
                $q = $ch;
                $i++;
                while ($i < $len) {
                    if ($sql[$i] === $q) {
                        if ($i + 1 < $len && $sql[$i + 1] === $q) {
                            $i += 2;
                            continue;
                        }
                        $i++;
                        break;
                    }
                    $i++;
                }
                continue;
            }
            if ($ch === ';' && !self::inside_trigger(substr($sql, $start, $i - $start))) {
                $part = trim(substr($sql, $start, $i - $start));
                if ($part !== '') {
                    $stmts[] = $part;
                }
                $start = $i + 1;
            }
            $i++;
        }
        $tail = trim(substr($sql, $start));
        if ($tail !== '') {
            $stmts[] = $tail;
        }
        return $stmts;
    }

    /**
     * Whether a semicolon after this text still belongs to the body of a CREATE TRIGGER statement.
     *
     * Like sqlite3_complete(), the statement ends only at an END which directly follows a semicolon.
     *
     * @param string $statement Text of the statement up to the semicolon
     * @return bool
     */
    private static function inside_trigger(string $statement): bool {
        $tokens = self::tokenize($statement);
        $words = array_column(array_slice($tokens, 0, 3), 'upper');
        if (($words[0] ?? '') !== 'CREATE') {
            return false;
        }
        $second = $words[1] ?? '';
        $temporary = in_array($second, ['TEMP', 'TEMPORARY'], true);
        if (($temporary ? ($words[2] ?? '') : $second) !== 'TRIGGER') {
            return false;
        }
        $count = count($tokens);
        return !($tokens[$count - 1]['upper'] === 'END' && ($tokens[$count - 2]['upper'] ?? '') === ';');
    }
}
