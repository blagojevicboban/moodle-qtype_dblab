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
 * Language strings (sr_cr) for qtype_dblab.
 *
 * @package    qtype_dblab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['allowinprocess'] = 'Дозволи оцењивање у истом процесу';
$string['allowinprocess_desc'] = 'Укључи само ако је proc_open забрањен на серверу и прихваташ извршавање ученичког SQL-а у главном PHP процесу.';
$string['correctansweris'] = 'Референтно SQL решење:';
$string['customschemasql'] = 'Сопствена SQL шема';
$string['dataset'] = 'Уграђена база података';
$string['envheading'] = 'Серверско SQLite окружење за оцењивање';
$string['envinfo'] = 'PHP pdo_sqlite: {$a->pdostatus} | Уграђени sql.js: {$a->sqljsversion} | proc_open доступан: {$a->procstatus}';
$string['gradingconfig'] = 'Опције оцењивања (JSON)';
$string['gradingmode'] = 'Режим оцењивања';
$string['gradingunavailable'] = 'Аутоматско серверско SQLite оцењивање није доступно (недостаје pdo_sqlite или proc_open). Потребно је ручно оцењивање.';
$string['hiddenseedsql'] = 'Скривени SQL подаци (против хардкодовања)';
$string['mode_ddl_schema'] = 'DDL структура шеме';
$string['mode_dml_state'] = 'DML резултујуће стање';
$string['mode_select_result'] = 'Поређење SELECT резултата';
$string['mode_sql_constraints'] = 'Ограничења SQL конструката';
$string['pdosqlitemissing'] = 'PHP екстензија pdo_sqlite је препоручена за аутоматско серверско оцењивање DBLab питања.';
$string['pleaseenterananswer'] = 'Унеси SQL упит.';
$string['pluginname'] = 'DBLab SQL';
$string['pluginname_help'] = 'Ученици пишу и тестирају SQLite упите у прегледачу, а Moodle проверава решење на серверу.';
$string['pluginnameadding'] = 'Додавање DBLab SQL питања';
$string['pluginnameediting'] = 'Уређивање DBLab SQL питања';
$string['pluginnamesummary'] = 'Аутоматски оцењивано SQLite питање са клијентском лабораторијом и серверском провером.';
$string['privacy:metadata'] = 'Тип питања DBLab не чува личне податке ван стандардних Moodle покушаја.';
$string['referencesql'] = 'Референтни SQL (само на серверу)';
$string['startersql'] = 'Почетни SQL';
