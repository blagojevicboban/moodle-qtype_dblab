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

$string['aihints'] = 'Lab Tutor hints';
$string['aihints_desc'] = 'Allow students to ask Lab Tutor for progressive hints on this question';
$string['aihints_help'] = 'When enabled and the optional Lab Tutor plugin (local_labtutor) is active on the site, students may ask for progressive hints without seeing the solution.';
$string['allowinprocess'] = 'Allow in-process grading fallback';
$string['allowinprocess_desc'] = 'Only enable if proc_open is disabled on your host and you accept running student SQL inside the web PHP process.';
$string['answer_decomposition'] = 'Decomposition into 3NF, such as R1(A, B); R2(B, C)';
$string['answer_er_attributes'] = 'Attributes';
$string['answer_er_cardinality'] = 'Cardinalities';
$string['answer_er_entities'] = 'Entities (and weak entities)';
$string['answer_er_generalizations'] = 'Generalizations';
$string['answer_er_keys'] = 'Keys of the entities';
$string['answer_er_participation'] = 'Mandatory participation';
$string['answer_er_relationships'] = 'Relationships';
$string['answer_keys'] = 'Candidate keys, such as {A, B}; {C}';
$string['answer_nf'] = 'Highest normal form of the relation';
$string['correctansweris'] = 'Reference solution:';
$string['customschemasql'] = 'Custom schema SQL';
$string['dataset'] = 'Built-in dataset';
$string['envheading'] = 'Server SQLite grading environment';
$string['envinfo'] = 'PHP pdo_sqlite: {$a->pdostatus} | Bundled sql.js: {$a->sqljsversion} | proc_open available: {$a->procstatus}';
$string['feedback_clauses_forbidden'] = 'The query must not use: {$a}.';
$string['feedback_clauses_missing'] = 'The query must use: {$a}.';
$string['feedback_column_count'] = 'The result does not have the expected number of columns.';
$string['feedback_column_names'] = 'The names of the columns are not the expected ones.';
$string['feedback_dbtests_caught'] = 'Your tests catch {$a->caught} of {$a->total} wrong schemas.';
$string['feedback_dbtests_check'] = 'A test has "-- rows:" without "-- check:" in front of it.';
$string['feedback_dbtests_empty'] = 'There are no tests. A test starts with "-- test: name".';
$string['feedback_dbtests_invalid'] = 'Tests which fail on the correct schema and do not count: {$a}.';
$string['feedback_dbtests_rows'] = 'The rows after "-- rows:" must be a JSON list of rows, such as [[1, "Ana"]].';
$string['feedback_forbidden'] = 'This is not allowed in an answer: {$a}.';
$string['feedback_grants_account'] = 'The name of the account cannot be read:';
$string['feedback_grants_columns'] = 'Columns can be listed only for a table:';
$string['feedback_grants_empty'] = 'Write at least one GRANT or REVOKE statement.';
$string['feedback_grants_grantoption'] = 'WITH GRANT OPTION is not allowed:';
$string['feedback_grants_object'] = 'The name of the table or routine cannot be read:';
$string['feedback_grants_privileges'] = 'One of the privileges cannot be used here; list them by name, such as SELECT, INSERT:';
$string['feedback_grants_syntax'] = 'This is not a GRANT or REVOKE statement:';
$string['feedback_grants_toomany'] = 'The answer has too many statements.';
$string['feedback_hidden'] = 'The result is right for the data you see, but not for other data. Check that the query does not depend on the values shown.';
$string['feedback_memory'] = 'The query used too much memory.';
$string['feedback_nosql_partial'] = '{$a->passed} of {$a->total} checks give the same result as the reference.';
$string['feedback_nosql_wrong'] = 'The result differs from the reference.';
$string['feedback_partial'] = 'Checks passed: {$a->passed} of {$a->total}.';
$string['feedback_passed'] = 'All verification checks passed.';
$string['feedback_routine_constant'] = 'The routine gives the same result for every call. The result must depend on the arguments or the data.';
$string['feedback_row'] = 'Row {$a} is not the expected one. Check the values and the order of the rows.';
$string['feedback_row_count'] = 'The result does not have the expected number of rows.';
$string['feedback_row_set'] = 'Some rows are not the expected ones.';
$string['feedback_setup'] = 'The question is not set up correctly, tell your teacher ({$a}).';
$string['feedback_sql_error'] = 'The database reported an error: {$a}';
$string['feedback_sql_unknown'] = 'The answer could not be run.';
$string['feedback_timeout'] = 'The query ran longer than {$a} s and was stopped.';
$string['gradingconfig'] = 'Grading options (JSON)';
$string['gradingmode'] = 'Grading mode';
$string['gradingunavailable'] = 'Server-side SQLite automatic grading is unavailable (missing pdo_sqlite or proc_open). Manual grading is required.';
$string['hiddenseedsql'] = 'Hidden seed SQL (anti-hardcode)';
$string['invaliderreference'] = 'The reference ER model must be valid er-v1 JSON with an entities array.';
$string['invalidgradingconfig'] = 'Grading options must be a valid JSON object.';
$string['invalidnormalization'] = 'Give "relation", such as R(A, B, C), and "fds", such as A -> B; B -> C.';
$string['invalidnosqlmodel'] = 'NoSQL grading options must specify "model" as "document", "kv", or "graph".';
$string['missingreferencesql'] = 'Reference solution is required for the selected grading mode.';
$string['mode_db_tests'] = 'Database unit tests written by the student';
$string['mode_ddl_schema'] = 'DDL schema structure';
$string['mode_dml_state'] = 'DML resulting state';
$string['mode_er_model'] = 'Conceptual ER model (compared with the teacher\'s model)';
$string['mode_grants_state'] = 'MariaDB grants of practice accounts (GRANT and REVOKE)';
$string['mode_normalization'] = 'Normalization (keys, normal form, decomposition)';
$string['mode_nosql_result'] = 'NoSQL result (documents, key-value or graph; the last statement is compared)';
$string['mode_nosql_state'] = 'NoSQL state (what the script leaves in the database, checked by hidden commands)';
$string['mode_ra_result'] = 'Relational algebra (result comparison)';
$string['mode_routine_result'] = 'MariaDB function or procedure (calls on the CodeLab runner)';
$string['mode_select_result'] = 'SELECT result comparison';
$string['mode_sql_constraints'] = 'SQL construct constraints';
$string['modehelp'] = 'Relational algebra: the reference is an expression or an SQL query. Normalization uses only the grading options, such as {"relation": "R(A, B, C)", "fds": "A -> B; B -> C", "ask": ["keys", "nf", "decomposition"]} MariaDB routine: customschemasql is MariaDB SQL, the reference defines the routine and the grading options list the calls, such as {"calls": ["SELECT f(1, 2)"], "hiddenCalls": ["CALL p(3)"], "ignoreRowOrder": false} Grants: the answer is GRANT and REVOKE statements for the accounts ana and marko, the reference too, and the options list checks run as an account, such as {"checks": [{"as": "ana", "sql": "SELECT naslov FROM knjiga"}], "hiddenChecks": []} ER model: the reference is the er-v1 JSON of the model (Save JSON in the ER editor of filter_dblab); the options may list synonyms, such as {"synonyms": {"ucenik": ["djak", "student"]}}. Every entity, attribute, key, relationship, cardinality, participation and generalization is an item with the same weight. Database tests: customschemasql is the correct schema, the reference stays empty and the grading options list the broken variants as full SQL scripts, such as {"broken": ["CREATE TABLE ..."]}. The student writes tests (-- test:, -- expect error, -- check:, -- rows:). Marks are the share of broken variants caught by a test which passes on the correct schema. NoSQL: customschemasql may stay empty when the options name a dataset of filter_dblab; the options hold the model, the dataset and, for the state mode, the checks, such as {"model": "document", "dataset": "school_doc", "calls": ["db.students.countDocuments()"], "hiddenCalls": [], "ignoreRowOrder": true}. The reference and the answer are scripts of that model (MongoDB, Redis or Cypher) and run on the CodeLab runner.';
$string['pdosqlitemissing'] = 'PHP extension pdo_sqlite is recommended for server-side automatic grading of DBLab questions.';
$string['pleaseanswerall'] = 'Please answer every part.';
$string['pleaseenterananswer'] = 'Please enter a SQL query.';
$string['pluginname'] = 'DBLab SQL';
$string['pluginname_help'] = 'Students write and test SQLite queries in the browser; Moodle verifies the answer on the server.';
$string['pluginnameadding'] = 'Adding a DBLab SQL question';
$string['pluginnameediting'] = 'Editing a DBLab SQL question';
$string['pluginnamesummary'] = 'Auto-graded SQLite database question with client-side sandbox and server-side verification.';
$string['privacy:metadata'] = 'The DBLab question type does not store personal data outside standard Moodle question attempts.';
$string['referencesql'] = 'Reference SQL (server-only)';
$string['sqliteversionwarn'] = 'Server PHP SQLite ({$a}) is older than 3.39 (bundled sql.js is 3.54.1); RIGHT/FULL JOIN may behave differently between preview and server grading.';
$string['startersql'] = 'Starter SQL';
$string['tb_calls'] = 'Test calls / checks (one per line)';
$string['tb_fds'] = 'Functional dependencies';
$string['tb_floattolerance'] = 'Float tolerance';
$string['tb_forbiddenkeywords'] = 'Forbidden keywords (comma-separated)';
$string['tb_hiddencalls'] = 'Hidden calls / checks (one per line)';
$string['tb_ignoreroworder'] = 'Ignore row order';
$string['tb_jsononlyhint'] = 'Configure options for this grading mode directly in the JSON box below.';
$string['tb_noreference'] = 'There is no solution to test. Write one in the Reference solution field; it is used only as a sample answer in this grading mode.';
$string['tb_nosqldataset'] = 'NoSQL dataset ID';
$string['tb_nosqlmodel'] = 'NoSQL model';
$string['tb_relation'] = 'Relation schema';
$string['tb_requiredclauses'] = 'Required clauses (comma-separated)';
$string['tb_strictcolnames'] = 'Strict column names';
$string['tb_strictroworder'] = 'Strict row order';
$string['tb_testgrading'] = 'Test grading (reference solution)';
$string['tb_testing'] = 'Running verification...';
$string['tb_verificationqueries'] = 'Verification SELECT queries (one per line)';
$string['testbuilder'] = 'Visual test builder';
