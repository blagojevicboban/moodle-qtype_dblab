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
 * Admin settings for qtype_dblab.
 *
 * @package    qtype_dblab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($ADMIN->fulltree) {
    $haspdo = extension_loaded('pdo_sqlite');
    $phpsqlite = $haspdo ? (new \PDO('sqlite::memory:'))->query('SELECT sqlite_version()')->fetchColumn() : '-';
    $hasproc = function_exists('proc_open');
    $a = (object) [
        'pdostatus' => $haspdo ? get_string('yes') . ' (SQLite ' . $phpsqlite . ')' : get_string('no'),
        'sqljsversion' => '3.54.1 (sql.js 1.17.0)',
        'procstatus' => $hasproc ? get_string('yes') : get_string('no'),
    ];
    $settings->add(new admin_setting_heading(
        'qtype_dblab/envinfo',
        get_string('envheading', 'qtype_dblab'),
        get_string('envinfo', 'qtype_dblab', $a)
    ));
    $settings->add(new admin_setting_configcheckbox(
        'qtype_dblab/allowinprocess',
        get_string('allowinprocess', 'qtype_dblab'),
        get_string('allowinprocess_desc', 'qtype_dblab'),
        0
    ));
}
