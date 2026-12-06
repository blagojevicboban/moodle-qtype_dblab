# Changelog

All notable changes to `qtype_dblab` are documented in this file.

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
