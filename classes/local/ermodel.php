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
 * Comparison of a student's conceptual ER model with the model of the teacher (format er-v1 of filter_dblab).
 *
 * @package    qtype_dblab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_dblab\local;

/**
 * Compares two ER models item by item: entities, attributes, keys, relationships, cardinalities, participation and
 * generalizations. Names are compared without case, diacritics and separators, with the synonyms of the teacher.
 *
 * @package    qtype_dblab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class ermodel {
    /** @var string[] The groups of items, in the order they are shown. */
    const GROUPS = ['entities', 'attributes', 'keys', 'relationships', 'cardinality', 'participation', 'generalizations'];

    /**
     * A name as it is compared: lower case ASCII letters and digits only.
     *
     * @param string $name
     * @return string
     */
    public static function name(string $name): string {
        $name = strtr(trim($name), [
            'č' => 'c', 'ć' => 'c', 'š' => 's', 'ž' => 'z', 'đ' => 'dj',
            'Č' => 'c', 'Ć' => 'c', 'Š' => 's', 'Ž' => 'z', 'Đ' => 'dj',
        ]);
        if (class_exists('\Transliterator')) {
            $transliterator = \Transliterator::create('Any-Latin; Latin-ASCII');
            $converted = $transliterator ? $transliterator->transliterate($name) : false;
            $name = $converted === false ? $name : $converted;
        }
        return preg_replace('/[^a-z0-9]+/', '', strtolower($name));
    }

    /**
     * The name of an element after the synonyms: every synonym stands for the first name of its list.
     *
     * @param string $name
     * @param array $aliases alias => name, from aliases()
     * @return string
     */
    private static function canon(string $name, array $aliases): string {
        $plain = self::name($name);
        return $aliases[$plain] ?? $plain;
    }

    /**
     * Synonyms of the options ({"student": ["djak", "ucenik"]}) as alias => name.
     *
     * @param array $synonyms
     * @return array
     */
    private static function aliases(array $synonyms): array {
        $aliases = [];
        foreach ($synonyms as $name => $list) {
            foreach ((array) $list as $alias) {
                $aliases[self::name((string) $alias)] = self::name((string) $name);
            }
        }
        return $aliases;
    }

    /**
     * Whether a decoded text is a model of er-v1 with entities.
     *
     * @param mixed $model
     * @return bool
     */
    public static function is_model($model): bool {
        return is_array($model) && ($model['schema'] ?? '') === 'er-v1' && is_array($model['entities'] ?? null);
    }

    /**
     * Entities by id, with their names after the synonyms.
     *
     * @param array $model
     * @param array $aliases
     * @return array canonical name => entity (the first one when a name is used twice)
     */
    private static function entities(array $model, array $aliases): array {
        $byname = [];
        foreach ($model['entities'] as $entity) {
            $byname[self::canon((string) ($entity['name'] ?? ''), $aliases)] ??= $entity;
        }
        return $byname;
    }

    /**
     * The attributes of an element by canonical name, as flags.
     *
     * @param array $element entity or relationship
     * @param array $aliases
     * @return array name => [key, multi, derived]
     */
    private static function attributes(array $element, array $aliases): array {
        $list = [];
        foreach ($element['attributes'] ?? [] as $attribute) {
            $list[self::canon((string) ($attribute['name'] ?? ''), $aliases)] = [
                !empty($attribute['key']), !empty($attribute['multi']), !empty($attribute['derived']),
            ];
        }
        return $list;
    }

    /**
     * The description of a relationship used to match it: the sorted entities of its ends.
     *
     * @param array $model
     * @param array $relationship
     * @param array $aliases
     * @return array {entities: string[], cards: string[], totals: string[]} sorted lists
     */
    private static function ends(array $model, array $relationship, array $aliases): array {
        $names = [];
        foreach ($model['entities'] as $entity) {
            $names[$entity['id'] ?? ''] = self::canon((string) ($entity['name'] ?? ''), $aliases);
        }
        $entities = [];
        $cards = [];
        $totals = [];
        foreach ($relationship['ends'] ?? [] as $end) {
            $name = $names[$end['entity'] ?? ''] ?? '?';
            $entities[] = $name;
            $cards[] = $name . ':' . (($end['card'] ?? '') === '1' ? '1' : 'N');
            $totals[] = $name . ':' . (empty($end['total']) ? '0' : '1');
        }
        sort($entities);
        sort($cards);
        sort($totals);
        return ['entities' => $entities, 'cards' => $cards, 'totals' => $totals];
    }

    /**
     * Compare the entities: existence (and weakness), attributes and keys.
     *
     * @param array $teacher
     * @param array $student
     * @param array $aliases
     * @return array group => [matched, total]
     */
    private static function compare_entities(array $teacher, array $student, array $aliases): array {
        $score = ['entities' => [0, 0], 'attributes' => [0, 0], 'keys' => [0, 0]];
        $given = self::entities($student, $aliases);
        foreach (self::entities($teacher, $aliases) as $name => $entity) {
            $other = $given[$name] ?? null;
            $score['entities'][1]++;
            if ($other !== null && (empty($entity['weak']) || !empty($other['weak']))) {
                $score['entities'][0]++;
            }
            $expected = self::attributes($entity, $aliases);
            $actual = $other === null ? [] : self::attributes($other, $aliases);
            foreach ($expected as $attribute => $flags) {
                $score['attributes'][1]++;
                // The kind of the attribute (multivalued, derived) counts, whether it is a key is the item of keys.
                if (isset($actual[$attribute]) && array_slice($actual[$attribute], 1) === array_slice($flags, 1)) {
                    $score['attributes'][0]++;
                }
            }
            $keyof = fn(array $attributes) => array_keys(array_filter($attributes, fn($flags) => $flags[0]));
            $score['keys'][1]++;
            $expectedkey = $keyof($expected);
            $actualkey = $keyof($actual);
            sort($expectedkey);
            sort($actualkey);
            if ($other !== null && $expectedkey === $actualkey) {
                $score['keys'][0]++;
            }
        }
        return $score;
    }

    /**
     * Compare the relationships: the same entities on the ends, the cardinalities, the participation and the attributes.
     *
     * @param array $teacher
     * @param array $student
     * @param array $aliases
     * @return array group => [matched, total]
     */
    private static function compare_relationships(array $teacher, array $student, array $aliases): array {
        $score = ['relationships' => [0, 0], 'cardinality' => [0, 0], 'participation' => [0, 0]];
        $taken = [];
        foreach ($teacher['relationships'] ?? [] as $relationship) {
            $expected = self::ends($teacher, $relationship, $aliases);
            $found = null;
            foreach ($student['relationships'] ?? [] as $i => $candidate) {
                if (!isset($taken[$i]) && self::ends($student, $candidate, $aliases)['entities'] === $expected['entities']) {
                    $taken[$i] = true;
                    $found = $candidate;
                    break;
                }
            }
            $actual = $found === null ? null : self::ends($student, $found, $aliases);
            $score['relationships'][1]++;
            $score['relationships'][0] += $actual === null ? 0 : 1;
            $score['cardinality'][1]++;
            $score['cardinality'][0] += $actual !== null && $actual['cards'] === $expected['cards'] ? 1 : 0;
            if (in_array(1, array_map(fn($end) => !empty($end['total']) ? 1 : 0, $relationship['ends'] ?? []), true)) {
                $score['participation'][1]++;
                $score['participation'][0] += $actual !== null && $actual['totals'] === $expected['totals'] ? 1 : 0;
            }
            // The attributes of the relationship are attributes too.
            foreach (self::attributes($relationship, $aliases) as $attribute => $flags) {
                $own = $found === null ? [] : self::attributes($found, $aliases);
                $score['relationships'][1]++;
                $score['relationships'][0] += isset($own[$attribute]) ? 1 : 0;
            }
        }
        return $score;
    }

    /**
     * Compare the generalizations: the parent and the children, then whether disjoint and total.
     *
     * @param array $teacher
     * @param array $student
     * @param array $aliases
     * @return array group => [matched, total]
     */
    private static function compare_generalizations(array $teacher, array $student, array $aliases): array {
        $score = ['generalizations' => [0, 0]];
        $describe = function (array $model, array $generalization) use ($aliases): array {
            $names = [];
            foreach ($model['entities'] as $entity) {
                $names[$entity['id'] ?? ''] = self::canon((string) ($entity['name'] ?? ''), $aliases);
            }
            $children = array_map(fn($id) => $names[$id] ?? '?', $generalization['children'] ?? []);
            sort($children);
            return [$names[$generalization['parent'] ?? ''] ?? '?', $children];
        };
        foreach ($teacher['generalizations'] ?? [] as $generalization) {
            $expected = $describe($teacher, $generalization);
            $score['generalizations'][1] += 2;
            foreach ($student['generalizations'] ?? [] as $candidate) {
                if ($describe($student, $candidate) === $expected) {
                    $score['generalizations'][0]++;
                    // The second item is the kind: disjoint or overlapping, total or partial.
                    $same = !empty($candidate['disjoint']) === !empty($generalization['disjoint'])
                        && !empty($candidate['total']) === !empty($generalization['total']);
                    $score['generalizations'][0] += $same ? 1 : 0;
                    break;
                }
            }
        }
        return $score;
    }

    /**
     * Compare a student's model with the model of the teacher.
     *
     * @param array $teacher
     * @param array $student
     * @param array $synonyms {"name": ["alias", ...]} of the grading options
     * @return array {matched: int, total: int, groups: array group => [matched, total]} only the groups with items
     */
    public static function compare(array $teacher, array $student, array $synonyms = []): array {
        $aliases = self::aliases($synonyms);
        $score = self::compare_entities($teacher, $student, $aliases)
            + self::compare_relationships($teacher, $student, $aliases)
            + self::compare_generalizations($teacher, $student, $aliases);
        $groups = [];
        foreach (self::GROUPS as $group) {
            if (!empty($score[$group][1])) {
                $groups[$group] = $score[$group];
            }
        }
        return [
            'matched' => array_sum(array_column($groups, 0)),
            'total' => array_sum(array_column($groups, 1)),
            'groups' => $groups,
        ];
    }
}
