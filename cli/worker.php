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
$introspect = !empty($job['introspect']);

try {
    $pdo = new PDO('sqlite::memory:');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec('PRAGMA foreign_keys = ON;');
    $pdo->exec('PRAGMA trusted_schema = OFF;');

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
    $verifyresults = [];
    foreach ($verifyqueries as $vq) {
        $verifyresults[] = $runstatements((string) $vq);
    }

    $schema = null;
    if ($introspect) {
        $tables = [];
        $st = $pdo->query("SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%' ORDER BY name");
        foreach ($st->fetchAll(PDO::FETCH_COLUMN) as $tname) {
            $safe = str_replace('"', '""', (string) $tname);
            $cols = $pdo->query('PRAGMA table_info("' . $safe . '")')->fetchAll(PDO::FETCH_ASSOC);
            $fks = $pdo->query('PRAGMA foreign_key_list("' . $safe . '")')->fetchAll(PDO::FETCH_ASSOC);
            $tables[strtolower((string) $tname)] = [
                'name' => (string) $tname,
                'columns' => $cols,
                'foreignKeys' => $fks,
            ];
        }
        $schema = $tables;
    }

    echo json_encode([
        'ok' => true,
        'result' => $result,
        'verifyResults' => $verifyresults,
        'schema' => $schema,
    ]);
} catch (Throwable $e) {
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
}
