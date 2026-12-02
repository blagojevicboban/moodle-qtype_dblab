# DBLab SQL Question Type (`qtype_dblab`)

Auto-graded SQLite database question type for Moodle with client-side WASM sandbox and isolated server-side `PDO_SQLITE` verification.

## Screenshots

| Live SQLite Quiz Attempt | Visual Test Builder |
|---|---|
| ![DBLab SQL quiz attempt](docs/screenshots/01-quiz-attempt.png) | ![DBLab Visual Test Builder](docs/screenshots/02-edit-test-builder.png) |

## Requirements

- Moodle 4.5 to 5.3, PHP 8.2+
- Required dependency: `filter_dblab`
- Recommended PHP extension: `pdo_sqlite` (checked on install and admin settings)
