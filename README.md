# DBLab SQL Question Type (`qtype_dblab`)

**Website:** [DBLab on CodeLab Edu](https://codelabedu.com/sqlite-database-lab-moodle) · [playground](https://codelabedu.com/play-dblab) · [free question packs](https://codelabedu.com/packs)

Auto-graded SQLite database question type for Moodle with client-side WASM sandbox and isolated server-side `PDO_SQLITE` verification.

## Screenshots

| Live SQLite Quiz Attempt | Visual Test Builder |
|---|---|
| ![DBLab SQL quiz attempt](docs/screenshots/01-quiz-attempt.png) | ![DBLab Visual Test Builder](docs/screenshots/02-edit-test-builder.png) |

## Indexes, views and triggers

Extra keys of the grading options (JSON):

- `ddl_schema`: `expectedTables[].indexes` (`{"columns": ["a", "b"], "unique": false}`, column order matters),
  `expectedViews` (`{"name": "v", "columns": ["a"]}`; other columns in the view are one failed check, unless you add
  `"extraColumns": true`) and `expectedTriggers` (any of `name`, `table`,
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

## Conceptual ER models, MariaDB routines/grants and database unit tests

- `er_model`: the student builds a conceptual ER diagram (`er-v1`) in the Chen editor; PHP compares entities (with
  optional synonyms, case/diacritic insensitive), attributes, keys, relationships and generalizations with partial credit.
- `routine_result`: grades MariaDB stored functions and procedures on the CodeLab runner by calling them with hidden
  arguments and checking the outputs.
- `grants_state`: grades `GRANT` and `REVOKE` statements against practice accounts on the CodeLab runner.
- `db_tests`: the student writes `-- test:` SQL unit-test blocks; marks are the share of the teacher's broken schema
  variants caught by tests that pass on the correct schema.

## NoSQL: documents, key-value and graph

- `nosql_result`: the answer is a script of the model (MongoDB shell, Redis commands or Cypher); the output of its last statement is
  compared with the reference. `nosql_state`: after the script the hidden checks run and each is an item of the mark, so what
  the script leaves in the database is graded.
- Grading options (JSON): `model` (`document`, `kv` or `graph`), `dataset` (an id of filter_dblab, such as `skola_doc`,
  `prodavnica_doc`; or write the script of the database into `customschemasql`), `calls` and `hiddenCalls` (the checks of
  `nosql_state`), `ignoreRowOrder`, `ignoreIds` (default true: generated ids are not compared).

  ```json
  {"model": "document", "dataset": "prodavnica_doc", "calls": ["db.porudzbine.countDocuments()"], "hiddenCalls": []}
  ```
- The engine of filter_dblab runs on the CodeLab runner as a Node.js program (`classes/local/nosql/*_bundle.mjs` are generated
  from the sources of filter_dblab; do not edit them). A student cannot read the reference or the checks: only the model and the
  dataset reach the browser.

## Requirements

- Moodle 4.5 to 5.3, PHP 8.2+
- Required dependency: `filter_dblab` 1.8.0+ (`2026122200`)
- Recommended PHP extension: `pdo_sqlite`, for the web server and for the command line PHP (checked on install and admin settings)
- SQLite answers are graded in a separate PHP command line process. The plugin finds the program by itself; if it does not,
  set *Site administration > Server > System paths > Path to PHP CLI*. An answer which the server cannot grade is marked as
  *Requires grading*
- Optional: `tiny_codelab` with a configured SQL runner for `routine_result`, `grants_state` and NoSQL questions (a runner with JavaScript)

## Example question banks

`examples/bp-2/` and `examples/bp-3/` hold Moodle XML banks for the Databases II and III courses (queries, relational algebra, normalisation, DDL objects, routines, practice-account grants). `examples/en/` holds the English banks on the same topics, with the English datasets, and `examples/nosql/` a NoSQL bank. Import them with *Question bank > Import > Moodle XML*. A unit test grades every reference answer against its own question.

## Support the project

This plugin is free and open source, and every feature in it stays free. If it is useful in your teaching, you can support its development:

- [Sponsor on GitHub](https://github.com/sponsors/blagojevicboban)
- [Donate via PayPal](https://paypal.me/blagojevicboban)

A donation is voluntary. It does not unlock features or buy support. Bug reports and ideas are just as welcome in the issue tracker of this repository.
