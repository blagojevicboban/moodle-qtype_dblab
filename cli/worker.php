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
 * Isolated CLI worker that executes a single SQLite verification job in an in-memory PDO database.
 *
 * Reads JSON payload from STDIN and prints JSON result to STDOUT.
 *
 * @package    qtype_dblab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// phpcs:ignoreFile moodle.Files.MoodleInternal.MoodleInternalNotNeeded

if (PHP_SAPI !== 'cli') {
    exit(1);
}

$raw = stream_get_contents(STDIN);
$job = json_decode((string) $raw, true);
if (!is_array($job)) {
    echo json_encode(['ok' => false, 'error' => 'Invalid worker payload']);
    exit(1);
}

if (!extension_loaded('pdo_sqlite')) {
    echo json_encode(['ok' => false, 'error' => 'pdo_sqlite extension is not loaded']);
    exit(1);
}

require_once(__DIR__ . '/../classes/local/sqltokens.php');

$maxrows = max(1, min(2000, (int) ($job['maxRows'] ?? 500)));
$seed = (string) ($job['seedSql'] ?? '');
$sql = (string) ($job['sql'] ?? '');
$verifyqueries = is_array($job['verifyQueries'] ?? null) ? $job['verifyQueries'] : [];
$actionsql = (string) ($job['actionSql'] ?? '');
$introspect = !empty($job['introspect']);

// Unit tests of a database (mode db_tests): every test of every variant runs on a fresh in-memory database.
if (is_array($job['dbTests'] ?? null)) {
    $same = function($a, $b): bool {
        if ($a === null || $b === null) {
            return $a === $b;
        }
        if (is_numeric($a) && is_numeric($b)) {
            return abs((float) $a - (float) $b) < 1e-9;
        }
        return (string) $a === (string) $b;
    };
    $runone = function(string $variant, array $test) use ($same): array {
        $pdo = new PDO('sqlite::memory:');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->exec('PRAGMA foreign_keys = ON;');
        $pdo->exec('PRAGMA trusted_schema = OFF;');
        $pdo->exec('PRAGMA max_page_count = 2560;');
        if (trim($variant) !== '') {
            $pdo->exec($variant);
        }
        $failed = false;
        try {
            foreach (\qtype_dblab\local\sqltokens::split_statements((string) $test['action']) as $stmt) {
                $pdo->exec($stmt);
            }
        } catch (Throwable $e) {
            $failed = true;
        }
        if (!empty($test['expectError']) !== $failed) {
            return ['passed' => false, 'reason' => $failed ? 'error' : 'noerror'];
        }
        if (trim((string) $test['check']) === '') {
            return ['passed' => true, 'reason' => ''];
        }
        try {
            $rows = $pdo->query((string) $test['check'])->fetchAll(PDO::FETCH_NUM);
        } catch (Throwable $e) {
            return ['passed' => false, 'reason' => 'check'];
        }
        $expected = is_array($test['rows'] ?? null) ? $test['rows'] : [];
        $ok = count($rows) === count($expected);
        for ($i = 0; $ok && $i < count($rows); $i++) {
            $ok = count($rows[$i]) === count($expected[$i]);
            for ($j = 0; $ok && $j < count($rows[$i]); $j++) {
                $ok = $same($rows[$i][$j], $expected[$i][$j]);
            }
        }
        return ['passed' => $ok, 'reason' => $ok ? '' : 'rows'];
    };
    $out = [];
    foreach ((array) ($job['dbTests']['variants'] ?? []) as $variant) {
        $line = [];
        foreach ((array) ($job['dbTests']['tests'] ?? []) as $test) {
            try {
                $line[] = $runone((string) $variant, $test);
            } catch (Throwable $e) {
                $line[] = ['passed' => false, 'reason' => 'error'];
            }
        }
        $out[] = $line;
    }
    echo json_encode(['ok' => true, 'dbTests' => $out]);
    exit(0);
}

try {
    $pdo = new PDO('sqlite::memory:');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec('PRAGMA foreign_keys = ON;');
    $pdo->exec('PRAGMA trusted_schema = OFF;');
    $pdo->exec('PRAGMA max_page_count = 2560;');

    if (trim($seed) !== '') {
        $pdo->exec($seed);
    }

    $runstatements = function(string $text) use ($pdo, $maxrows): array {
        $stmts = \qtype_dblab\local\sqltokens::split_statements($text);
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
                while (($row = $st->fetch(PDO::FETCH_NUM)) !== false) {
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
    };

    $result = $runstatements($sql);

    // The teacher's actions set off triggers. One which the database refuses is a result too, so it is not an error.
    foreach (\qtype_dblab\local\sqltokens::split_statements($actionsql) as $action) {
        try {
            $runstatements($action);
        } catch (PDOException $e) {
            continue;
        }
    }
    $verifyresults = [];
    foreach ($verifyqueries as $vq) {
        $verifyresults[] = $runstatements((string) $vq);
    }

    $schema = null;
    $views = null;
    $triggers = null;
    if ($introspect) {
        $tables = [];
        $st = $pdo->query("SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%' ORDER BY name");
        foreach ($st->fetchAll(PDO::FETCH_COLUMN) as $tname) {
            $safe = str_replace('"', '""', (string) $tname);
            $cols = $pdo->query('PRAGMA table_info("' . $safe . '")')->fetchAll(PDO::FETCH_ASSOC);
            $fks = $pdo->query('PRAGMA foreign_key_list("' . $safe . '")')->fetchAll(PDO::FETCH_ASSOC);
            $indexes = [];
            foreach ($pdo->query('PRAGMA index_list("' . $safe . '")')->fetchAll(PDO::FETCH_ASSOC) as $index) {
                $iname = str_replace('"', '""', (string) $index['name']);
                $parts = $pdo->query('PRAGMA index_info("' . $iname . '")')->fetchAll(PDO::FETCH_ASSOC);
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
        $schema = $tables;

        $views = [];
        $st = $pdo->query("SELECT name FROM sqlite_master WHERE type = 'view'");
        foreach ($st->fetchAll(PDO::FETCH_COLUMN) as $vname) {
            $safe = str_replace('"', '""', (string) $vname);
            try {
                $cols = $pdo->query('PRAGMA table_info("' . $safe . '")')->fetchAll(PDO::FETCH_ASSOC);
            } catch (PDOException $e) {
                // A view over a dropped table has no columns.
                $cols = [];
            }
            $views[strtolower((string) $vname)] = array_map(fn($c) => strtolower((string) $c['name']), $cols);
        }

        $triggers = [];
        $st = $pdo->query("SELECT name, tbl_name, sql FROM sqlite_master WHERE type = 'trigger'");
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $row) {
            // Timing and event are the words in front of ON.
            $words = array_column(\qtype_dblab\local\sqltokens::tokenize((string) $row['sql']), 'upper');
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
    }

    echo json_encode([
        'ok' => true,
        'result' => $result,
        'verifyResults' => $verifyresults,
        'schema' => $schema,
        'views' => $views,
        'triggers' => $triggers,
    ]);
} catch (Throwable $e) {
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
}
