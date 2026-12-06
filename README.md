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

## Relational algebra and normalization

- `ra_result`: the answer is an expression of relational algebra (syntax in the filter README). The reference solution
  is an expression too, or an SQL query whose rows are taken as a set. Row order never counts; hidden seed rows work as
  for `SELECT` questions.
- `normalization`: no SQL is involved. The grading options hold the problem, and every asked part is a third (or half)
  of the mark:

  ```json
  {"relation": "R(A, B, C, D)", "fds": "A -> B; B -> C", "ask": ["keys", "nf", "decomposition"]}
  ```

  `keys` are all candidate keys (`{A, D}`), `nf` the highest normal form, and `decomposition` any decomposition which
  keeps every attribute, joins without loss, preserves the dependencies and has all parts in 3NF. Without `ask` all
  three are asked. Only the relation and the dependencies are sent to the browser.

## Requirements

- Moodle 4.5 to 5.3, PHP 8.2+
- Required dependency: `filter_dblab`
- Recommended PHP extension: `pdo_sqlite` (checked on install and admin settings)

## Example question banks

`examples/bp-2/` and `examples/bp-3/` hold Moodle XML banks for the Databases II and III courses (queries, relational algebra, normalisation, DDL objects, routines, practice-account grants). Import them with *Question bank > Import > Moodle XML*. A unit test grades every reference answer against its own question.
