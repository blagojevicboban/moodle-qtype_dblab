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
 * Server-side isolated SQLite verifier for qtype_dblab.
 *
 * @package    qtype_dblab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_dblab\local;

/**
 * One SQLite job of the verifier on a fresh in-memory database.
 *
 * Used by cli/worker.php in a child process without Moodle, and by sqlite_process inside the web process when the site
 * allows that. So the class may use nothing but PHP and sqltokens.
 *
 * @package    qtype_dblab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class sqlite_job {
    /**
     * Run a job.
     *
     * @param array $job {seedSql, sql, verifyQueries, actionSql, introspect, maxRows} or {dbTests: {variants, tests}}
     * @return array
     */
    public static function run(array $job): array {
        // Unit tests of a database (mode db_tests): every test of every variant runs on a fresh in-memory database.
        if (is_array($job['dbTests'] ?? null)) {
            return ['ok' => true, 'dbTests' => self::run_tests($job['dbTests'])];
        }
        $maxrows = max(1, min(2000, (int) ($job['maxRows'] ?? 500)));
        try {
            $pdo = self::open();
            $seed = (string) ($job['seedSql'] ?? '');
            if (trim($seed) !== '') {
                $pdo->exec($seed);
            }
            $result = self::statements($pdo, (string) ($job['sql'] ?? ''), $maxrows);
            // The teacher's actions set off triggers. One which the database refuses is a result too, so it is not an error.
            foreach (sqltokens::split_statements((string) ($job['actionSql'] ?? '')) as $action) {
                try {
                    self::statements($pdo, $action, $maxrows);
                } catch (\PDOException $e) {
                    continue;
                }
            }
            $verifyresults = [];
            foreach (is_array($job['verifyQueries'] ?? null) ? $job['verifyQueries'] : [] as $query) {
                $verifyresults[] = self::statements($pdo, (string) $query, $maxrows);
            }
            $introspect = !empty($job['introspect']);
            return [
                'ok' => true,
                'result' => $result,
                'verifyResults' => $verifyresults,
                'schema' => $introspect ? self::tables($pdo) : null,
                'views' => $introspect ? self::views($pdo) : null,
                'triggers' => $introspect ? self::triggers($pdo) : null,
            ];
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * An empty in-memory database with the limits of the verifier.
     *
     * @return \PDO
     */
    private static function open(): \PDO {
        $pdo = new \PDO('sqlite::memory:');
        $pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
        $pdo->exec('PRAGMA foreign_keys = ON;');
        $pdo->exec('PRAGMA trusted_schema = OFF;');
        $pdo->exec('PRAGMA max_page_count = 2560;');
        return $pdo;
    }

    /**
     * Run statements and return the rows of the last one that has a result.
     *
     * @param \PDO $pdo
     * @param string $text
     * @param int $maxrows
     * @return array{columns: string[], rows: array[], truncated: bool}
     */
    private static function statements(\PDO $pdo, string $text, int $maxrows): array {
        $stmts = sqltokens::split_statements($text);
        $last = ['columns' => [], 'rows' => [], 'truncated' => false];
        foreach ($stmts as $stmt) {
            $st = $pdo->query($stmt);
            if ($st === false) {
                continue;
            }
            $colcount = $st->columnCount();
            if ($colcount > 0) {
                $cols = [];
                for ($c = 0; $c < $colcount; $c++) {
                    $meta = $st->getColumnMeta($c);
                    $cols[] = (string) ($meta['name'] ?? ('col' . $c));
                }
                $rows = [];
                $truncated = false;
                while (($row = $st->fetch(\PDO::FETCH_NUM)) !== false) {
                    if (count($rows) >= $maxrows) {
                        $truncated = true;
                        break;
                    }
                    $rows[] = $row;
                }
                $last = ['columns' => $cols, 'rows' => $rows, 'truncated' => $truncated];
            }
        }
        return $last;
    }

    /**
     * Every test on every variant of the database.
     *
     * @param array $job {variants: string[], tests: array[]}
     * @return array[]
     */
    private static function run_tests(array $job): array {
        $out = [];
        foreach ((array) ($job['variants'] ?? []) as $variant) {
            $line = [];
            foreach ((array) ($job['tests'] ?? []) as $test) {
                try {
                    $line[] = self::run_test((string) $variant, $test);
                } catch (\Throwable $e) {
                    $line[] = ['passed' => false, 'reason' => 'error'];
                }
            }
            $out[] = $line;
        }
        return $out;
    }

    /**
     * One test on a fresh database.
     *
     * @param string $variant
     * @param array $test {action, expectError, check, rows}
     * @return array{passed: bool, reason: string}
     */
    private static function run_test(string $variant, array $test): array {
        $pdo = self::open();
        if (trim($variant) !== '') {
            $pdo->exec($variant);
        }
        $failed = false;
        try {
            foreach (sqltokens::split_statements((string) $test['action']) as $stmt) {
                $pdo->exec($stmt);
            }
        } catch (\Throwable $e) {
            $failed = true;
        }
        if (!empty($test['expectError']) !== $failed) {
            return ['passed' => false, 'reason' => $failed ? 'error' : 'noerror'];
        }
        if (trim((string) $test['check']) === '') {
            return ['passed' => true, 'reason' => ''];
        }
        try {
            $rows = $pdo->query((string) $test['check'])->fetchAll(\PDO::FETCH_NUM);
        } catch (\Throwable $e) {
            return ['passed' => false, 'reason' => 'check'];
        }
        $expected = is_array($test['rows'] ?? null) ? $test['rows'] : [];
        $ok = count($rows) === count($expected);
        for ($i = 0; $ok && $i < count($rows); $i++) {
            $ok = count($rows[$i]) === count($expected[$i]);
            for ($j = 0; $ok && $j < count($rows[$i]); $j++) {
                $ok = self::same($rows[$i][$j], $expected[$i][$j]);
            }
        }
        return ['passed' => $ok, 'reason' => $ok ? '' : 'rows'];
    }

    /**
     * Whether two values of a result are the same (numbers by value, the rest as text).
     *
     * @param mixed $a
     * @param mixed $b
     * @return bool
     */
    private static function same($a, $b): bool {
        if ($a === null || $b === null) {
            return $a === $b;
        }
        if (is_numeric($a) && is_numeric($b)) {
            return abs((float) $a - (float) $b) < 1e-9;
        }
        return (string) $a === (string) $b;
    }

    /**
     * The tables with their columns, foreign keys and indexes, by name in lower case.
     *
     * @param \PDO $pdo
     * @return array
     */
    private static function tables(\PDO $pdo): array {
        $tables = [];
        $st = $pdo->query("SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%' ORDER BY name");
        foreach ($st->fetchAll(\PDO::FETCH_COLUMN) as $tname) {
            $safe = str_replace('"', '""', (string) $tname);
            $cols = $pdo->query('PRAGMA table_info("' . $safe . '")')->fetchAll(\PDO::FETCH_ASSOC);
            $fks = $pdo->query('PRAGMA foreign_key_list("' . $safe . '")')->fetchAll(\PDO::FETCH_ASSOC);
            $indexes = [];
            foreach ($pdo->query('PRAGMA index_list("' . $safe . '")')->fetchAll(\PDO::FETCH_ASSOC) as $index) {
                $iname = str_replace('"', '""', (string) $index['name']);
                $parts = $pdo->query('PRAGMA index_info("' . $iname . '")')->fetchAll(\PDO::FETCH_ASSOC);
                $indexes[] = [
                    'unique' => !empty($index['unique']),
                    'columns' => array_map(fn($p) => strtolower((string) $p['name']), $parts),
                ];
            }
            $tables[strtolower((string) $tname)] = [
                'name' => (string) $tname,
                'columns' => $cols,
                'foreignKeys' => $fks,
                'indexes' => $indexes,
            ];
        }
        return $tables;
    }

    /**
     * The columns of the views, by name in lower case.
     *
     * @param \PDO $pdo
     * @return array
     */
    private static function views(\PDO $pdo): array {
        $views = [];
        $st = $pdo->query("SELECT name FROM sqlite_master WHERE type = 'view'");
        foreach ($st->fetchAll(\PDO::FETCH_COLUMN) as $vname) {
            $safe = str_replace('"', '""', (string) $vname);
            try {
                $cols = $pdo->query('PRAGMA table_info("' . $safe . '")')->fetchAll(\PDO::FETCH_ASSOC);
            } catch (\PDOException $e) {
                // A view over a dropped table has no columns.
                $cols = [];
            }
            $views[strtolower((string) $vname)] = array_map(fn($c) => strtolower((string) $c['name']), $cols);
        }
        return $views;
    }

    /**
     * The triggers with their table, timing and event.
     *
     * @param \PDO $pdo
     * @return array[]
     */
    private static function triggers(\PDO $pdo): array {
        $triggers = [];
        $st = $pdo->query("SELECT name, tbl_name, sql FROM sqlite_master WHERE type = 'trigger'");
        foreach ($st->fetchAll(\PDO::FETCH_ASSOC) as $row) {
            // Timing and event are the words in front of ON.
            $words = array_column(sqltokens::tokenize((string) $row['sql']), 'upper');
            $on = array_search('ON', $words, true);
            $head = array_slice($words, 0, $on === false ? 0 : $on);
            $timing = in_array('INSTEAD', $head, true) ? 'INSTEAD OF' : (in_array('AFTER', $head, true) ? 'AFTER' : 'BEFORE');
            $event = array_values(array_intersect($head, ['INSERT', 'UPDATE', 'DELETE']));
            $triggers[] = [
                'name' => strtolower((string) $row['name']),
                'table' => strtolower((string) $row['tbl_name']),
                'timing' => $timing,
                'event' => $event[0] ?? '',
            ];
        }
        return $triggers;
    }
}
