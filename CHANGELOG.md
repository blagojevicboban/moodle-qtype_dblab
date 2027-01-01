# Changelog

All notable changes to `qtype_dblab` are documented in this file.

## [1.8.1] - 2027-01-01

### Fixed
- The option *Lab Tutor hints* of a question was lost in course backups and copies of a quiz. Restoring a backup on the same site could also make a second copy of a question that is already there.

## [1.8.0] - 2027-01-01

### Added
- New option *Allow AI hints* of a question: with the plugin `local_labtutor` installed and switched on, students get its hints on that question, also in a quiz. Off by default.

## [1.7.0] - 2026-12-28

### Changed
- MariaDB routines: an answer which gives the same result for every call, such as `RETURN 5`, gets no marks when the results should differ. The feedback says why.
- DDL questions: a view with columns which were not asked for (`SELECT *`) no longer gets full marks; they are one failed check. To allow them, add `"extraColumns": true` to the view in the grading options.

### Fixed
- Example questions whose correct result was empty, so that any query without rows got full marks: *SELECT 04*, *SELECT 05*, *HAVING 01* and *Podupit 03* (`examples/bp-2`), *NoSQL 01*, *02* and *03* (`examples/nosql`, they used a field and a key which the sample data does not have).
- The example question *ER 01* (`examples/bp-2`) names the attributes, keys and participation it grades.
- *Funkcija 01* and *Function 01*: the calls have different correct results, so a constant is right for one of them at most.

Questions imported earlier keep the old text and checks: import the files again to get the corrected ones.

## [1.6.1] - 2026-12-28

### Fixed
- Feedback of a wrong answer is a sentence in the language of the student (which clause is missing, which row differs, how many checks passed) in place of an internal code such as `row_mismatch:1`. *Test grading* in the question form uses the same sentences.
- The example question *Prava 03* gave full marks without the `REVOKE` it asks for. Questions imported earlier keep the old checks: correct their grading options or import the file again.

## [1.6.0] - 2026-12-27

### Fixed
- Questions graded with SQLite got no marks on servers where PHP runs as PHP-FPM or as an Apache module, because the verifier was started with the web server's PHP program. It now uses the *Path to PHP CLI* of the site administration, or the PHP command line program next to the PHP of the web server.
- When the server cannot grade (the verifier does not start, `pdo_sqlite` is missing, or the CodeLab runner is not available or busy) the answer is marked as *Requires grading* and is not counted as wrong. The teacher can grade it, or regrade the attempt later.
- The setting *Allow in-process grading fallback* works: without `proc_open` the grading stopped with an error even when it was on.

### Added
- English question banks: queries, relational algebra and normalization, data changes and database objects, ER model, MariaDB routines and grants (`examples/en/`).
- Behat scenarios of a quiz attempt, PHPUnit tests of attempts, and a CI check that the NoSQL engine and the datasets are the ones of `filter_dblab`.

### Changed
- The SQLite job and the process which runs it are classes of their own (`sqlite_job`, `sqlite_process`).

## [1.5.0] - 2026-12-27

### Added
- Contextual visual Test Builder in the question editing form supporting SQL/RA, DML, Normalization, NoSQL and MariaDB routine modes.
- "Test grading" button in the question editing form backed by the new `qtype_dblab_test_grading` AJAX external service. For normalization the correct answer is computed from the relation and its dependencies.
- Full form validation for `gradingconfig` JSON, required `referencesql`, `er-v1` ER references and NoSQL `model`.
- English SQL (`examples/en/sql-basics.xml`) and NoSQL (`examples/nosql/nosql.xml`) Moodle XML question banks.
- Node unit tests (`tests/js/edit_attempt.test.mjs`) and CI job checking JS lazy imports, strings and NoSQL bundles.

### Changed
- Lazy-load `edit-lazy.js` and `filter_dblab` workspaces in `attempt.js` (requires `filter_dblab` 1.9.0).
- Regenerated NoSQL grading bundles with positional `$`, `$lookup` pipeline, `$graphLookup` and Cypher `shortestPath`.
- Extracted tabular result comparison into `qtype_dblab\local\result_diff`.

## [1.4.1] - 2026-12-25

- Import of Moodle XML: white space between two characters that need escaping (for example a space between `&` and `<`, or a line break between two HTML tags) was lost. The export now writes every field in a `<text>` element. Files of earlier versions can still be imported, without PHP warnings.

## [1.4.0] - 2026-12-22

### Added
- The English datasets of filter_dblab 1.8.0 (SQLite and non-relational) can be used in questions. A new question gets the dataset in the language set in filter_dblab; existing questions keep theirs.

## [1.3.2] - 2026-12-13

### Changed
- The SQLite grading worker limits the size of the in-memory database (about 10 MB), so a script that fills it fails fast instead of using the memory of the server.

## [1.3.1] - 2026-12-13

### Fixed
- The feedback of a passed question no longer says SQLite: it is the same for every grading mode, and the label of the reference answer is "Reference solution", not "Reference SQL solution".
- NoSQL questions show a readable message for a wrong result and for a partly right state (X of Y checks), not a code.

## [1.3.0] - 2026-12-13

### Added
- Grading modes `nosql_result` and `nosql_state` for the NoSQL models of filter_dblab 1.5.0: documents (MongoDB shell), key-value (Redis) and graph (Cypher). The engine is not ported to PHP: the same code, generated into one bundle per model (`classes/local/nosql/*_bundle.mjs`, `devtools/bundle-nosql.mjs` in the DBLab workspace), runs as a Node.js program on the CodeLab runner.
- `nosql_result` compares what the last statement returns; `nosql_state` compares what hidden checks (`calls`, `hiddenCalls`) return after the script, one item of the mark each. Options: `model`, `dataset` (a dataset of filter_dblab, or `customschemasql`), `ignoreRowOrder`, `ignoreIds`.
- The student works in the NoSQL workspace of filter_dblab, in the model and the dataset of the question.

## [1.2.0] - 2026-12-06

### Added
- Grading modes `routine_result` (functions and procedures), `grants_state` (privileges) on the CodeLab runner, and `er_model` (conceptual ER model, compared in PHP with synonyms and partial credit).
- Example question banks for Baze podataka II and III in `examples/`, with GRANT and REVOKE questions.
- Grading mode `db_tests`: the student writes unit tests of a database; marks are the share of the teacher's broken schema variants caught by tests which pass on the correct schema.

## [1.1.0] - 2026-12-06

### Added
- Grading modes `ra_result` (relational algebra) and `normalization` (candidate keys, highest normal form, 3NF decomposition).
- DML grading can run `actionSql`, and schema grading checks indexes, views and triggers.

### Fixed
- `CREATE TRIGGER` was cut at its first semicolon.

## [1.0.0] - 2026-12-02

### Added
- Stable 1.0.0 release with visual Test Builder, color-coded review row diff, SQLite version warning and Backup/Restore PHPUnit test.

## [0.1.0] - 2026-12-02

### Added
- Auto-graded SQLite Moodle Quiz question type with embedded client-side DBLab sandbox (public config only; reference SQL and hidden seed data stay strictly server-side).
- Isolated child-process `PDO_SQLITE` server verifier (`proc_open` with hard 2 s timeout, 64 MB memory limit, `:memory:` DB, `foreign_keys = ON`, `trusted_schema = OFF`).
- PHP SQL tokenizer blocking `ATTACH`, `DETACH`, `VACUUM INTO`, `load_extension` and disallowed `PRAGMA` statements, plus token-level `requiredClauses` and `forbiddenKeywords` checks.
- Four grading modes: `select_result` (with anti-hardcode `hiddenseedsql`), `dml_state`, `ddl_schema` and `sql_constraints`.
- Admin environment status panel (`pdo_sqlite`, PHP SQLite version vs. bundled `sql.js` 3.54.1, `proc_open`), Moodle 2 Backup & Restore, PHPUnit tests and `en`/`sr_lt`/`sr_cr` translations.
