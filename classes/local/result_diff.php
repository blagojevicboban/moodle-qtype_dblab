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
 * Result set comparison helper for qtype_dblab.
 *
 * @package    qtype_dblab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_dblab\local;

/**
 * Compares two tabular SQLite result sets with configurable row order, column names and float tolerance.
 *
 * @package    qtype_dblab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class result_diff {
    /**
     * Compare two SQLite result sets.
     *
     * @param array $expected {columns: string[], rows: array[]}
     * @param array $actual {columns: string[], rows: array[]}
     * @param array $opts Grading options
     * @return array{match: bool, reason: string}
     */
    public static function compare(array $expected, array $actual, array $opts = []): array {
        $strictorder = !empty($opts['strictRowOrder']);
        $strictcols = !empty($opts['strictColumnNames']);
        $tol = isset($opts['floatTolerance']) ? (float) $opts['floatTolerance'] : 0.01;

        $expcols = array_map('strtolower', $expected['columns'] ?? []);
        $actcols = array_map('strtolower', $actual['columns'] ?? []);
        if (count($expcols) !== count($actcols)) {
            return ['match' => false, 'reason' => 'column_count_mismatch'];
        }
        if ($strictcols && $expcols !== $actcols) {
            return ['match' => false, 'reason' => 'column_names_mismatch'];
        }

        $exprows = $expected['rows'] ?? [];
        $actrows = $actual['rows'] ?? [];
        if (count($exprows) !== count($actrows)) {
            return ['match' => false, 'reason' => 'row_count_mismatch'];
        }

        $normrow = function (array $row): array {
            return array_map(fn($v) => $v === null ? null : (is_numeric($v) ? (float) $v : trim((string) $v)), $row);
        };
        $expnorm = array_map($normrow, $exprows);
        $actnorm = array_map($normrow, $actrows);

        if ($strictorder) {
            for ($i = 0; $i < count($expnorm); $i++) {
                if (!self::rows_equal($expnorm[$i], $actnorm[$i], $tol)) {
                    return ['match' => false, 'reason' => 'row_mismatch:' . ($i + 1)];
                }
            }
            return ['match' => true, 'reason' => ''];
        }

        $used = [];
        foreach ($expnorm as $er) {
            $found = false;
            foreach ($actnorm as $idx => $ar) {
                if (!isset($used[$idx]) && self::rows_equal($er, $ar, $tol)) {
                    $used[$idx] = true;
                    $found = true;
                    break;
                }
            }
            if (!$found) {
                return ['match' => false, 'reason' => 'row_set_mismatch'];
            }
        }
        return ['match' => true, 'reason' => ''];
    }

    /**
     * Check whether two normalised rows are equal within the float tolerance.
     *
     * @param array $a
     * @param array $b
     * @param float $tol
     * @return bool
     */
    private static function rows_equal(array $a, array $b, float $tol): bool {
        if (count($a) !== count($b)) {
            return false;
        }
        for ($i = 0; $i < count($a); $i++) {
            if ($a[$i] === null || $b[$i] === null) {
                if ($a[$i] !== $b[$i]) {
                    return false;
                }
            } else if (is_float($a[$i]) && is_float($b[$i])) {
                if (abs($a[$i] - $b[$i]) > $tol) {
                    return false;
                }
            } else if ((string) $a[$i] !== (string) $b[$i]) {
                return false;
            }
        }
        return true;
    }
}
