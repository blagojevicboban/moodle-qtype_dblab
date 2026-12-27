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
 * Functional dependencies and normalisation. Sets of attributes are bit masks.
 *
 * The same algorithms as filter_dblab/engine/normalize, so a change there belongs here too.
 *
 * @package    qtype_dblab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_dblab\local;

/**
 * Candidate keys, normal forms and checks of decompositions.
 *
 * @package    qtype_dblab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class normalize {
    /** @var int Largest number of attributes. */
    public const MAX_ATTRIBUTES = 15;

    /** @var int Largest number of dependencies. */
    private const MAX_DEPENDENCIES = 60;

    /** @var string Pattern of a name. */
    private const NAME = '[\p{L}_][\p{L}\p{N}_]*';

    /**
     * Read a relation such as "R(A, B, C)".
     *
     * @param string $text Relation
     * @return array{name: string, attributes: string[]}
     * @throws \InvalidArgumentException
     */
    public static function parse_relation(string $text): array {
        $matched = preg_match('/^\s*(' . self::NAME . ')\s*\(([^()]*)\)\s*$/u', $text, $match);
        $attributes = $matched
            ? array_values(array_filter(array_map('trim', explode(',', $match[2])), fn($a) => $a !== ''))
            : [];
        $valid = preg_grep('/^' . self::NAME . '$/u', $attributes);
        if (
            !$attributes || count($valid) !== count($attributes) || count($attributes) > self::MAX_ATTRIBUTES
            || count(array_unique(array_map('mb_strtolower', $attributes))) !== count($attributes)
        ) {
            throw new \InvalidArgumentException('relation');
        }
        return ['name' => $match[1], 'attributes' => $attributes];
    }

    /**
     * Read a set of attributes such as "A, B" (or "AB" when every attribute is one letter).
     *
     * @param string[] $attributes Attributes of the relation
     * @param string $text Set
     * @return int Bit mask
     * @throws \InvalidArgumentException
     */
    public static function parse_set(array $attributes, string $text): int {
        $known = array_map('mb_strtolower', $attributes);
        $compact = !array_filter($known, fn($a) => mb_strlen($a) !== 1);
        $mask = 0;
        foreach (preg_split('/[\s,{}]+/u', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $part) {
            $names = [mb_strtolower($part)];
            if (!in_array($names[0], $known, true) && $compact) {
                $names = mb_str_split($names[0]);
            }
            foreach ($names as $name) {
                $index = array_search($name, $known, true);
                if ($index === false) {
                    throw new \InvalidArgumentException('unknownattr');
                }
                $mask |= 1 << $index;
            }
        }
        return $mask;
    }

    /**
     * Read dependencies such as "A, B -> C; C -> D", split into single attributes on the right.
     *
     * @param string[] $attributes Attributes of the relation
     * @param string $text Dependencies, separated by semicolons or new lines
     * @return array<int, array{0: int, 1: int}> Pairs of left and right side
     * @throws \InvalidArgumentException
     */
    public static function parse_dependencies(array $attributes, string $text): array {
        $result = [];
        foreach (preg_split('/[;\n]/', $text) as $line) {
            if (trim($line) === '') {
                continue;
            }
            $sides = preg_split('/->|→/u', $line);
            if (count($sides) !== 2) {
                throw new \InvalidArgumentException('dependency');
            }
            $left = self::parse_set($attributes, $sides[0]);
            $right = self::parse_set($attributes, $sides[1]);
            if (!$left || !$right) {
                throw new \InvalidArgumentException('dependency');
            }
            for ($i = 0; $i < count($attributes); $i++) {
                if ($right & ~$left & (1 << $i)) {
                    $result[] = [$left, 1 << $i];
                }
            }
        }
        if (count($result) > self::MAX_DEPENDENCIES) {
            throw new \InvalidArgumentException('toolarge');
        }
        return $result;
    }

    /**
     * Read the relations of a decomposition such as "R1(A, B); R2(B, C)".
     *
     * @param string[] $attributes Attributes of the relation
     * @param string $text Decomposition
     * @return int[]
     * @throws \InvalidArgumentException
     */
    public static function parse_decomposition(array $attributes, string $text): array {
        preg_match_all('/\(([^()]*)\)/u', $text, $matches);
        $parts = array_map(fn($set) => self::parse_set($attributes, $set), $matches[1]);
        $rest = preg_replace(['/[\p{L}_]?[\p{L}\p{N}_]*\s*\([^()]*\)/u', '/[\s;,]/u'], '', $text);
        if (!$parts || count($parts) > self::MAX_ATTRIBUTES * 2 || $rest !== '' || in_array(0, $parts, true)) {
            throw new \InvalidArgumentException('decomposition');
        }
        return $parts;
    }

    /**
     * Read candidate keys: "{A, B}; {C}" or "AB; C".
     *
     * @param string[] $attributes Attributes of the relation
     * @param string $text Keys
     * @return int[] Distinct keys, sorted
     * @throws \InvalidArgumentException
     */
    public static function parse_keys(array $attributes, string $text): array {
        if (str_contains($text, '{')) {
            preg_match_all('/\{([^{}]*)\}/u', $text, $matches);
            if (trim(preg_replace(['/\{[^{}]*\}/u', '/[;,]/'], '', $text)) !== '') {
                throw new \InvalidArgumentException('keys');
            }
            $sets = $matches[1];
        } else {
            $sets = preg_split('/[;\n]/', $text);
        }
        $keys = [];
        foreach ($sets as $set) {
            if (trim($set) !== '') {
                $keys[] = self::parse_set($attributes, $set);
            }
        }
        $keys = array_values(array_unique($keys));
        sort($keys);
        return $keys;
    }

    /**
     * Closure of a set of attributes.
     *
     * @param int $set Attributes
     * @param array $dependencies Dependencies
     * @return int
     */
    public static function closure(int $set, array $dependencies): int {
        do {
            $before = $set;
            foreach ($dependencies as [$left, $right]) {
                if (($set & $left) === $left) {
                    $set |= $right;
                }
            }
        } while ($set !== $before);
        return $set;
    }

    /**
     * The non-empty subsets of a set of attributes, smaller ones first.
     *
     * @param int $set Attributes
     * @return int[]
     */
    private static function subsets(int $set): array {
        $bysize = [];
        for ($s = $set; $s > 0; $s = ($s - 1) & $set) {
            $bysize[substr_count(decbin($s), '1')][] = $s;
        }
        ksort($bysize);
        $result = [];
        foreach ($bysize as $group) {
            sort($group);
            array_push($result, ...$group);
        }
        return $result;
    }

    /**
     * Candidate keys of a relation, or of a part of it under the projected dependencies.
     *
     * @param int $relation Attributes of the relation
     * @param array $dependencies Dependencies
     * @return int[]
     */
    public static function candidate_keys(int $relation, array $dependencies): array {
        $keys = [];
        foreach (self::subsets($relation) as $set) {
            foreach ($keys as $key) {
                if (($set & $key) === $key) {
                    continue 2;
                }
            }
            if ((self::closure($set, $dependencies) & $relation) === $relation) {
                $keys[] = $set;
            }
        }
        return $keys;
    }

    /**
     * The highest normal form of a relation or of a part of it (1NF is assumed: values are atomic).
     *
     * @param int $relation Attributes
     * @param array $dependencies Dependencies of the whole relation
     * @return string 1NF, 2NF, 3NF or BCNF
     */
    public static function normal_form(int $relation, array $dependencies): string {
        $keys = self::candidate_keys($relation, $dependencies);
        $prime = array_reduce($keys, fn($all, $key) => $all | $key, 0);
        foreach ($keys as $key) {
            foreach (self::subsets($key) as $part) {
                if ($part !== $key && (self::closure($part, $dependencies) & $relation & ~$part & ~$prime)) {
                    return '1NF';
                }
            }
        }
        $form = 'BCNF';
        foreach (self::subsets($relation) as $left) {
            $closed = self::closure($left, $dependencies) & $relation;
            if ($closed === $relation || $closed === $left) {
                continue;
            }
            if ($closed & ~$left & ~$prime) {
                return '2NF';
            }
            $form = '3NF';
        }
        return $form;
    }

    /**
     * A minimal cover: single attributes on the right, nothing extraneous on the left, nothing redundant.
     *
     * @param array $dependencies Dependencies with single attributes on the right
     * @return array
     */
    public static function minimal_cover(array $dependencies): array {
        foreach (array_keys($dependencies) as $i) {
            [$left, $right] = $dependencies[$i];
            for ($bit = 1; $bit <= $left; $bit <<= 1) {
                $smaller = $left & ~$bit;
                if (($left & $bit) && $smaller && (self::closure($smaller, $dependencies) & $right)) {
                    $left = $smaller;
                    $dependencies[$i][0] = $left;
                }
            }
        }
        $cover = array_values(array_unique($dependencies, SORT_REGULAR));
        for ($i = 0; $i < count($cover);) {
            $others = $cover;
            array_splice($others, $i, 1);
            if (self::closure($cover[$i][0], $others) & $cover[$i][1]) {
                $cover = $others;
            } else {
                $i++;
            }
        }
        return $cover;
    }

    /**
     * A lossless, dependency preserving decomposition into 3NF (synthesis from the minimal cover).
     *
     * @param int $relation Attributes of the relation
     * @param array $dependencies Dependencies
     * @return int[]
     */
    public static function decompose(int $relation, array $dependencies): array {
        $groups = [];
        foreach (self::minimal_cover($dependencies) as [$left, $right]) {
            $groups[$left] = ($groups[$left] ?? $left) | $right;
        }
        $parts = array_values($groups);
        $keys = self::candidate_keys($relation, $dependencies);
        $haskey = false;
        foreach ($parts as $part) {
            foreach ($keys as $key) {
                $haskey = $haskey || ($part & $key) === $key;
            }
        }
        if (!$haskey) {
            $parts[] = $keys[0];
        }
        $result = [];
        foreach ($parts as $i => $part) {
            foreach ($parts as $j => $other) {
                if ($j !== $i && ($other & $part) === $part && ($other !== $part || $j < $i)) {
                    continue 2;
                }
            }
            $result[] = $part;
        }
        return $result;
    }

    /**
     * Names of the attributes in a set.
     *
     * @param string[] $attributes Attributes of the relation
     * @param int $mask Set
     * @return string
     */
    public static function set_text(array $attributes, int $mask): string {
        return implode(', ', array_filter($attributes, fn($i) => $mask & (1 << $i), ARRAY_FILTER_USE_KEY));
    }

    /**
     * Whether the natural join of the parts gives back exactly the relation (the chase test).
     *
     * @param int $count Number of attributes
     * @param int[] $parts Parts
     * @param array $dependencies Dependencies
     * @return bool
     */
    public static function is_lossless(int $count, array $parts, array $dependencies): bool {
        // Symbol 0 is the distinguished value of its column.
        $rows = [];
        foreach (array_values($parts) as $r => $part) {
            for ($c = 0; $c < $count; $c++) {
                $rows[$r][$c] = ($part & (1 << $c)) ? 0 : $r + 1;
            }
        }
        do {
            $changed = false;
            foreach ($dependencies as [$left, $right]) {
                $groups = [];
                foreach ($rows as $r => $row) {
                    $key = [];
                    for ($c = 0; $c < $count; $c++) {
                        if ($left & (1 << $c)) {
                            $key[] = $row[$c];
                        }
                    }
                    $groups[implode(',', $key)][] = $r;
                }
                foreach ($groups as $group) {
                    for ($c = 0; $c < $count; $c++) {
                        if (!($right & (1 << $c))) {
                            continue;
                        }
                        $values = array_unique(array_map(fn($r) => $rows[$r][$c], $group));
                        if (count($values) < 2) {
                            continue;
                        }
                        $keep = min($values);
                        foreach (array_keys($rows) as $r) {
                            if (in_array($rows[$r][$c], $values, true)) {
                                $rows[$r][$c] = $keep;
                            }
                        }
                        $changed = true;
                    }
                }
            }
        } while ($changed);
        foreach ($rows as $row) {
            if (!array_filter($row)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Whether every dependency can be checked inside the parts.
     *
     * @param int[] $parts Parts
     * @param array $dependencies Dependencies
     * @return bool
     */
    public static function preserves_dependencies(array $parts, array $dependencies): bool {
        foreach ($dependencies as [$left, $right]) {
            $known = $left;
            do {
                $before = $known;
                foreach ($parts as $part) {
                    $known |= self::closure($known & $part, $dependencies) & $part;
                }
            } while ($known !== $before);
            if (($known & $right) !== $right) {
                return false;
            }
        }
        return true;
    }

    /**
     * Whether a decomposition keeps every attribute, joins without loss, preserves dependencies and is in 3NF.
     *
     * @param int $count Number of attributes
     * @param int[] $parts Parts
     * @param array $dependencies Dependencies
     * @return bool
     */
    public static function is_good_decomposition(int $count, array $parts, array $dependencies): bool {
        if (array_reduce($parts, fn($all, $part) => $all | $part, 0) !== (1 << $count) - 1) {
            return false;
        }
        if (!self::is_lossless($count, $parts, $dependencies) || !self::preserves_dependencies($parts, $dependencies)) {
            return false;
        }
        foreach ($parts as $part) {
            if (!in_array(self::normal_form($part, $dependencies), ['3NF', 'BCNF'], true)) {
                return false;
            }
        }
        return true;
    }

    /**
     * The correct answer of a normalization question, in the form a student writes it.
     *
     * @param string $relationtext
     * @param string $fdstext
     * @return array<string, string> keys, nf and decomposition; empty when the task cannot be read
     */
    public static function correct_answer(string $relationtext, string $fdstext): array {
        try {
            $attributes = self::parse_relation($relationtext)['attributes'];
            $dependencies = self::parse_dependencies($attributes, $fdstext);
        } catch (\InvalidArgumentException $e) {
            return [];
        }
        $all = (1 << count($attributes)) - 1;
        $parts = self::decompose($all, $dependencies);
        return [
            'keys' => implode('; ', array_map(
                fn($key) => '{' . self::set_text($attributes, $key) . '}',
                self::candidate_keys($all, $dependencies)
            )),
            'nf' => self::normal_form($all, $dependencies),
            'decomposition' => implode('; ', array_map(
                fn($part, $i) => 'R' . ($i + 1) . '(' . self::set_text($attributes, $part) . ')',
                $parts,
                array_keys($parts)
            )),
        ];
    }
}
