# DBLab SQL Question Type (`qtype_dblab`)

Auto-graded SQLite database question type for Moodle with client-side WASM sandbox and isolated server-side `PDO_SQLITE` verification.

## Screenshots

| Live SQLite Quiz Attempt | Visual Test Builder |
|---|---|
| ![DBLab SQL quiz attempt](docs/screenshots/01-quiz-attempt.png) | ![DBLab Visual Test Builder](docs/screenshots/02-edit-test-builder.png) |

## Indexes, views and triggers

Extra keys of the grading options (JSON):

- `ddl_schema`: `expectedTables[].indexes` (`{"columns": ["a", "b"], "unique": false}`, column order matters),
  `expectedViews` (`{"name": "v", "columns": ["a"]}`) and `expectedTriggers` (any of `name`, `table`,
  `timing` = `BEFORE` | `AFTER` | `INSTEAD OF`, `event` = `INSERT` | `UPDATE` | `DELETE`).
- `dml_state`: `actionSql`, statements run after the answer and after the reference solution, before the verification
  queries. Use them to set off the student's triggers. An action which the database refuses does not fail the run.

## Requirements

- Moodle 4.5 to 5.3, PHP 8.2+
- Required dependency: `filter_dblab`
- Recommended PHP extension: `pdo_sqlite` (checked on install and admin settings)
