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
 * Unit tests of a database written by a student (grading mode db_tests): reading the script.
 *
 * Same format as the DBLab workspace (engine/db_tests.js):
 *
 *     -- test: negative quantity is refused
 *     INSERT INTO stavka VALUES (1, -5);
 *     -- expect error
 *     -- check: SELECT COUNT(*) FROM stavka
 *     -- rows: [[0]]
 *
 * @package    qtype_dblab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_dblab\local;

/**
 * Reads a script of database tests.
 *
 * @package    qtype_dblab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class dbtests {
    /**
     * Read a script.
     *
     * @param string $text Script
     * @return array{tests: array, error: string} error is "empty", "rows" or "check", else ""
     */
    public static function parse(string $text): array {
        $tests = [];
        $current = null;
        $section = 'action';
        foreach (preg_split('/\r\n|\n|\r/', $text) as $line) {
            if (preg_match('/^\s*--\s*(test|check|rows)\s*:\s*(.*)$/i', $line, $m)) {
                $key = strtolower($m[1]);
                if ($key === 'test') {
                    $tests[] = ['name' => trim($m[2]), 'action' => '', 'expectError' => false, 'check' => '',
                        'rows' => null, 'rowstext' => null];
                    $current = count($tests) - 1;
                    $section = 'action';
                } else if ($current !== null && $key === 'check') {
                    $tests[$current]['check'] = $m[2];
                    $section = 'check';
                } else if ($current !== null) {
                    $tests[$current]['rowstext'] = $m[2];
                    $section = 'rows';
                }
            } else if ($current !== null && preg_match('/^\s*--\s*expect\s+error\s*$/i', $line)) {
                $tests[$current]['expectError'] = true;
            } else if ($current !== null) {
                $field = ['action' => 'action', 'check' => 'check', 'rows' => 'rowstext'][$section];
                $tests[$current][$field] .= ($section === 'action' ? '' : "\n") . $line . ($section === 'action' ? "\n" : '');
            }
        }
        if (!$tests) {
            return ['tests' => [], 'error' => 'empty'];
        }
        foreach ($tests as &$test) {
            $test['action'] = trim($test['action']);
            $test['check'] = trim($test['check']);
            if ($test['rowstext'] !== null) {
                if ($test['check'] === '') {
                    return ['tests' => $tests, 'error' => 'check'];
                }
                $rows = json_decode($test['rowstext'], true);
                if (!is_array($rows) || array_filter($rows, fn($row) => !is_array($row))) {
                    return ['tests' => $tests, 'error' => 'rows'];
                }
                $test['rows'] = array_values(array_map('array_values', $rows));
            }
            unset($test['rowstext']);
        }
        unset($test);
        return ['tests' => $tests, 'error' => ''];
    }
}
