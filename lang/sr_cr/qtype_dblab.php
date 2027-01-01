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

$string['aihints'] = 'Lab Tutor наговештаји';
$string['aihints_desc'] = 'Дозволи ученицима да траже постепене наговештаје од Lab Tutor-а на овом питању';
$string['aihints_help'] = 'Када је укључено и опциони додатак Lab Tutor (local_labtutor) је активан на сајту, ученици могу тражити постепене наговештаје без готовог решења.';
$string['allowinprocess'] = 'Дозволи оцењивање у истом процесу';
$string['allowinprocess_desc'] = 'Укључи само ако је proc_open забрањен на серверу и прихваташ извршавање ученичког SQL-а у главном PHP процесу.';
$string['answer_decomposition'] = 'Декомпозиција у 3NF, на пример R1(A, B); R2(B, C)';
$string['answer_er_attributes'] = 'Атрибути';
$string['answer_er_cardinality'] = 'Кардиналности';
$string['answer_er_entities'] = 'Ентитети (и слаби ентитети)';
$string['answer_er_generalizations'] = 'Генерализације';
$string['answer_er_keys'] = 'Кључеви ентитета';
$string['answer_er_participation'] = 'Обавезно учешће';
$string['answer_er_relationships'] = 'Везе';
$string['answer_keys'] = 'Кључеви кандидати, на пример {A, B}; {C}';
$string['answer_nf'] = 'Највиша нормална форма релације';
$string['correctansweris'] = 'Референтно решење:';
$string['customschemasql'] = 'Сопствена SQL шема';
$string['dataset'] = 'Уграђена база података';
$string['envheading'] = 'Серверско SQLite окружење за оцењивање';
$string['envinfo'] = 'PHP pdo_sqlite: {$a->pdostatus} | Уграђени sql.js: {$a->sqljsversion} | proc_open доступан: {$a->procstatus}';
$string['feedback_clauses_forbidden'] = 'Упит не сме да користи: {$a}.';
$string['feedback_clauses_missing'] = 'Упит мора да користи: {$a}.';
$string['feedback_column_count'] = 'Резултат нема очекивани број колона.';
$string['feedback_column_names'] = 'Називи колона нису очекивани.';
$string['feedback_dbtests_caught'] = 'Број погрешних шема које ваши тестови откривају: {$a->caught} од {$a->total}.';
$string['feedback_dbtests_check'] = 'Тест има „-- rows:“, а испред нема „-- check:“.';
$string['feedback_dbtests_empty'] = 'Нема тестова. Тест почиње са „-- test: назив“.';
$string['feedback_dbtests_invalid'] = 'Број тестова који падају и на исправној шеми, па се не рачунају: {$a}.';
$string['feedback_dbtests_rows'] = 'Редови после „-- rows:“ морају бити JSON листа редова, на пример [[1, "Ana"]].';
$string['feedback_forbidden'] = 'Ово није дозвољено у одговору: {$a}.';
$string['feedback_grants_account'] = 'Назив налога не може да се прочита:';
$string['feedback_grants_columns'] = 'Колоне се могу навести само за табелу:';
$string['feedback_grants_empty'] = 'Напишите бар једну наредбу GRANT или REVOKE.';
$string['feedback_grants_grantoption'] = 'WITH GRANT OPTION није дозвољено:';
$string['feedback_grants_object'] = 'Назив табеле или рутине не може да се прочита:';
$string['feedback_grants_privileges'] = 'Неко од права овде не може да се користи; наведите их по називу, на пример SELECT, INSERT:';
$string['feedback_grants_syntax'] = 'Ово није наредба GRANT или REVOKE:';
$string['feedback_grants_toomany'] = 'Одговор има превише наредби.';
$string['feedback_hidden'] = 'Резултат је тачан за податке које видите, али не и за друге податке. Проверите да упит не зависи од приказаних вредности.';
$string['feedback_memory'] = 'Упит је потрошио превише меморије.';
$string['feedback_nosql_partial'] = '{$a->passed} од {$a->total} провера даје исти резултат као референца.';
$string['feedback_nosql_wrong'] = 'Резултат се разликује од референтног.';
$string['feedback_partial'] = 'Успешних провера: {$a->passed} од {$a->total}.';
$string['feedback_passed'] = 'Све провере су успешно прошле.';
$string['feedback_routine_constant'] = 'Рутина даје исти резултат за сваки позив. Резултат мора да зависи од аргумената или података.';
$string['feedback_row'] = 'Ред {$a} није очекиван. Проверите вредности и редослед редова.';
$string['feedback_row_count'] = 'Резултат нема очекивани број редова.';
$string['feedback_row_set'] = 'Неки редови нису очекивани.';
$string['feedback_setup'] = 'Питање није исправно подешено, обавестите наставника ({$a}).';
$string['feedback_sql_error'] = 'База је пријавила грешку: {$a}';
$string['feedback_sql_unknown'] = 'Одговор није могао да се изврши.';
$string['feedback_timeout'] = 'Упит је радио дуже од {$a} s и прекинут је.';
$string['gradingconfig'] = 'Опције оцењивања (JSON)';
$string['gradingmode'] = 'Режим оцењивања';
$string['gradingunavailable'] = 'Аутоматско серверско SQLite оцењивање није доступно (недостаје pdo_sqlite или proc_open). Потребно је ручно оцењивање.';
$string['hiddenseedsql'] = 'Скривени SQL подаци (против хардкодовања)';
$string['invaliderreference'] = 'Референтни ER модел мора бити исправан er-v1 JSON са низом entities.';
$string['invalidgradingconfig'] = 'Опције оцењивања морају бити исправан JSON објекат.';
$string['invalidnormalization'] = 'Наведи "relation", на пример R(A, B, C), и "fds", на пример A -> B; B -> C.';
$string['invalidnosqlmodel'] = 'NoSQL опције оцењивања морају навести "model" као "document", "kv" или "graph".';
$string['missingreferencesql'] = 'Референтно решење је обавезно за изабрани режим оцењивања.';
$string['mode_db_tests'] = 'Јединични тестови базе које пише ученик';
$string['mode_ddl_schema'] = 'DDL структура шеме';
$string['mode_dml_state'] = 'DML резултујуће стање';
$string['mode_er_model'] = 'Концептуални ER модел (пореди се са моделом наставника)';
$string['mode_grants_state'] = 'MariaDB права вежбовних налога (GRANT и REVOKE)';
$string['mode_normalization'] = 'Нормализација (кључеви, нормална форма, декомпозиција)';
$string['mode_nosql_result'] = 'NoSQL резултат (документи, кључ–вредност или граф; пореди се последња наредба)';
$string['mode_nosql_state'] = 'NoSQL стање (шта скрипта оставља у бази, проверавају скривене наредбе)';
$string['mode_ra_result'] = 'Релациона алгебра (поређење резултата)';
$string['mode_routine_result'] = 'MariaDB функција или процедура (позиви на CodeLab runner-у)';
$string['mode_select_result'] = 'Поређење SELECT резултата';
$string['mode_sql_constraints'] = 'Ограничења SQL конструката';
$string['modehelp'] = 'Релациона алгебра: решење је израз или SQL упит. Нормализација користи само опције оцењивања, на пример {"relation": "R(A, B, C)", "fds": "A -> B; B -> C", "ask": ["keys", "nf", "decomposition"]} MariaDB рутина: customschemasql је MariaDB SQL, решење дефинише рутину, а опције оцењивања наводе позиве, на пример {"calls": ["SELECT f(1, 2)"], "hiddenCalls": ["CALL p(3)"], "ignoreRowOrder": false} Права: одговор су наредбе GRANT и REVOKE за налоге ana и marko, а такво је и решење; опције оцењивања наводе провере које се извршавају као налог, на пример {"checks": [{"as": "ana", "sql": "SELECT naslov FROM knjiga"}], "hiddenChecks": []} ER модел: решење је er-v1 JSON модела (Сачувај JSON у ER едитору филтера filter_dblab); опције могу да наведу синониме, на пример {"synonyms": {"ucenik": ["djak", "student"]}}. Сваки ентитет, атрибут, кључ, веза, кардиналност, учешће и генерализација је ставка исте тежине. Тестови базе: customschemasql је исправна шема, референца остаје празна, а опције оцењивања наводе покварене варијанте као целе SQL скрипте, на пример {"broken": ["CREATE TABLE ..."]}. Ученик пише тестове (-- test:, -- expect error, -- check:, -- rows:). Поени су удео покварених варијанти које хвата тест који пролази на исправној шеми. NoSQL: customschemasql може да остане празан ако опције наводе скуп података из filter_dblab; опције садрже модел, скуп података и, за режим стања, провере, на пример {"model": "document", "dataset": "skola_doc", "calls": ["db.ucenici.countDocuments()"], "hiddenCalls": [], "ignoreRowOrder": true}. Референца и одговор су скрипте тог модела (MongoDB, Redis или Cypher) и извршавају се на CodeLab runner-у.';
$string['pdosqlitemissing'] = 'PHP екстензија pdo_sqlite је препоручена за аутоматско серверско оцењивање DBLab питања.';
$string['pleaseanswerall'] = 'Одговори на сваки део.';
$string['pleaseenterananswer'] = 'Унеси SQL упит.';
$string['pluginname'] = 'DBLab SQL';
$string['pluginname_help'] = 'Ученици пишу и тестирају SQLite упите у прегледачу, а Moodle проверава решење на серверу.';
$string['pluginnameadding'] = 'Додавање DBLab SQL питања';
$string['pluginnameediting'] = 'Уређивање DBLab SQL питања';
$string['pluginnamesummary'] = 'Аутоматски оцењивано SQLite питање са клијентском лабораторијом и серверском провером.';
$string['privacy:metadata'] = 'Тип питања DBLab не чува личне податке ван стандардних Moodle покушаја.';
$string['referencesql'] = 'Референтни SQL (само на серверу)';
$string['sqliteversionwarn'] = 'Серверски PHP SQLite ({$a}) је старији од 3.39 (уграђени sql.js је 3.54.1); RIGHT/FULL JOIN се могу разликовати између прегледа и серверске оцене.';
$string['startersql'] = 'Почетни SQL';
$string['tb_calls'] = 'Тест позиви / провере (по један у реду)';
$string['tb_fds'] = 'Функционалне зависности';
$string['tb_floattolerance'] = 'Толеранција децимала';
$string['tb_forbiddenkeywords'] = 'Забрањене кључне речи (одвојене зарезом)';
$string['tb_hiddencalls'] = 'Скривени позиви / провере (по један у реду)';
$string['tb_ignoreroworder'] = 'Игнориши редослед редова';
$string['tb_jsononlyhint'] = 'Опције за овај режим оцењивања подесите директно у JSON пољу испод.';
$string['tb_noreference'] = 'Нема решења за проверу. Упишите га у поље за референтно решење; у овом режиму оцењивања служи само као пример одговора.';
$string['tb_nosqldataset'] = 'ID NoSQL скупа података';
$string['tb_nosqlmodel'] = 'NoSQL модел';
$string['tb_relation'] = 'Шема релације';
$string['tb_requiredclauses'] = 'Обавезне клаузуле (одвојене зарезом)';
$string['tb_strictcolnames'] = 'Строги називи колона';
$string['tb_strictroworder'] = 'Строги редослед редова';
$string['tb_testgrading'] = 'Тестирај оцењивање (референтно решење)';
$string['tb_testing'] = 'Покрећем проверу...';
$string['tb_verificationqueries'] = 'Верификациони SELECT упити (по један у реду)';
$string['testbuilder'] = 'Визуелни креатор тестова';
