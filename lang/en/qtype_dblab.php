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
 * Language strings (en) for qtype_dblab.
 *
 * @package    qtype_dblab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['allowinprocess'] = 'Allow in-process grading fallback';
$string['allowinprocess_desc'] = 'Only enable if proc_open is disabled on your host and you accept running student SQL inside the web PHP process.';
$string['correctansweris'] = 'Reference SQL solution:';
$string['customschemasql'] = 'Custom schema SQL';
$string['dataset'] = 'Built-in dataset';
$string['envheading'] = 'Server SQLite grading environment';
$string['envinfo'] = 'PHP pdo_sqlite: {$a->pdostatus} | Bundled sql.js: {$a->sqljsversion} | proc_open available: {$a->procstatus}';
$string['gradingconfig'] = 'Grading options (JSON)';
$string['gradingmode'] = 'Grading mode';
$string['gradingunavailable'] = 'Server-side SQLite automatic grading is unavailable (missing pdo_sqlite or proc_open). Manual grading is required.';
$string['hiddenseedsql'] = 'Hidden seed SQL (anti-hardcode)';
$string['mode_ddl_schema'] = 'DDL schema structure';
$string['mode_dml_state'] = 'DML resulting state';
$string['mode_select_result'] = 'SELECT result comparison';
$string['mode_sql_constraints'] = 'SQL construct constraints';
$string['pdosqlitemissing'] = 'PHP extension pdo_sqlite is recommended for server-side automatic grading of DBLab questions.';
$string['pleaseenterananswer'] = 'Please enter a SQL query.';
$string['pluginname'] = 'DBLab SQL';
$string['pluginname_help'] = 'Students write and test SQLite queries in the browser; Moodle verifies the answer on the server.';
$string['pluginnameadding'] = 'Adding a DBLab SQL question';
$string['pluginnameediting'] = 'Editing a DBLab SQL question';
$string['pluginnamesummary'] = 'Auto-graded SQLite database question with client-side sandbox and server-side verification.';
$string['privacy:metadata'] = 'The DBLab question type does not store personal data outside standard Moodle question attempts.';
$string['referencesql'] = 'Reference SQL (server-only)';
$string['startersql'] = 'Starter SQL';
