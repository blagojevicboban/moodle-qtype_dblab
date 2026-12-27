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
    echo json_encode(['ok' => false, 'error' => 'pdo_sqlite extension is not loaded', 'unavailable' => true]);
    exit(1);
}

require_once(__DIR__ . '/../classes/local/sqltokens.php');
require_once(__DIR__ . '/../classes/local/sqlite_job.php');

echo json_encode(\qtype_dblab\local\sqlite_job::run($job));
