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
 * Server-side isolated SQLite verifier for qtype_dblab.
 *
 * @package    qtype_dblab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_dblab\local;

/**
 * Runs student SQL inside a child PHP CLI process with hard timeout and memory limits.
 *
 * @package    qtype_dblab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class verifier {
    /** @var string Why the worker could not run in this grading, empty when it could. */
    private static string $workerfailure = '';

    /**
     * Check whether the server can run isolated SQLite grading.
     *
     * @return array{available: bool, reason: string}
     */
    public static function check_environment(): array {
        if (!extension_loaded('pdo_sqlite')) {
            return ['available' => false, 'reason' => 'pdo_sqlite'];
        }
        if (!sqlite_process::can_start() && !get_config('qtype_dblab', 'allowinprocess')) {
            return ['available' => false, 'reason' => 'proc_open'];
        }
        return ['available' => true, 'reason' => ''];
    }

    /**
     * Validate student SQL against forbidden constructs before execution.
     *
     * @param string $sql
     * @return string|null Forbidden construct name or null if safe
     */
    public static function validate_safety(string $sql): ?string {
        return sqltokens::find_forbidden($sql);
    }

    /**
     * Execute a worker job in an isolated PHP CLI child process with a hard wall-clock timeout.
     *
     * @param array $payload Worker JSON payload
     * @param float $timeoutsec Hard timeout in seconds
     * @return array
     */
    public static function run_worker(array $payload, float $timeoutsec = sqlite_process::TIMEOUT_SEC): array {
        $result = sqlite_process::run($payload, $timeoutsec);
        if (!empty($result['unavailable'])) {
            self::$workerfailure = (string) $result['error'];
        }
        return $result;
    }

    /**
     * Compare two SQLite result sets with configurable row order, column names and float tolerance.
     *
     * @param array $expected {columns: string[], rows: array[]}
     * @param array $actual {columns: string[], rows: array[]}
     * @param array $opts Grading options
     * @return array{match: bool, reason: string}
     */
    public static function compare_results(array $expected, array $actual, array $opts = []): array {
        return result_diff::compare($expected, $actual, $opts);
    }

    /**
     * Grade a student SQL answer against question configuration.
     *
     * @param array $questioncfg {dataset, customschemasql, gradingmode, referencesql, hiddenseedsql, gradingconfig}
     * @param string $studentsql
     * @return array{fraction: float, passed: bool, message: string, details: array}
     */
    public static function grade(array $questioncfg, string $studentsql): array {
        self::$workerfailure = '';
        $result = self::grade_mode($questioncfg, $studentsql);
        if (self::$workerfailure !== '') {
            // The server failed, so the answer was not graded at all: this must not look like a wrong answer.
            debugging('qtype_dblab: the SQLite worker cannot run: ' . self::$workerfailure, DEBUG_NORMAL);
            return ['fraction' => 0.0, 'passed' => false, 'message' => 'env_unavailable:worker', 'details' => []];
        }
        return $result;
    }

    /**
     * Whether a result of grade() says that the server could not grade, so that the answer waits for the teacher.
     *
     * @param array $result
     * @return bool
     */
    public static function is_ungraded(array $result): bool {
        return strpos((string) ($result['message'] ?? ''), 'env_unavailable:') === 0;
    }

    /**
     * Grade by the mode of the question.
     *
     * @param array $questioncfg
     * @param string $studentsql
     * @return array{fraction: float, passed: bool, message: string, details: array}
     */
    private static function grade_mode(array $questioncfg, string $studentsql): array {
        $opts = json_decode((string) ($questioncfg['gradingconfig'] ?? '{}'), true);
        if (!is_array($opts)) {
            $opts = [];
        }
        $mode = (string) ($questioncfg['gradingmode'] ?? 'select_result');
        // Normalisation is computed in PHP, so it needs neither SQLite nor a worker process.
        if ($mode === 'normalization') {
            return self::grade_normalization($opts, $studentsql);
        }

        // The model of an ER diagram is compared in PHP, so it needs neither SQLite nor the runner.
        if ($mode === 'er_model') {
            return self::grade_er($questioncfg, $studentsql, $opts);
        }

        // Routines of MariaDB run on the CodeLab runner (tiny_codelab), not in SQLite.
        if ($mode === 'routine_result') {
            return self::grade_routine($questioncfg, $studentsql, $opts);
        }

        if ($mode === 'grants_state') {
            return self::grade_grants($questioncfg, $studentsql, $opts);
        }

        // NoSQL answers run on the engine of filter_dblab, as a Node.js program on the CodeLab runner.
        if ($mode === 'nosql_result' || $mode === 'nosql_state') {
            return self::grade_nosql($questioncfg, $studentsql, $opts, $mode === 'nosql_state');
        }

        $env = self::check_environment();
        if (!$env['available']) {
            return ['fraction' => 0.0, 'passed' => false, 'message' => 'env_unavailable:' . $env['reason'], 'details' => []];
        }
        if ($mode === 'ra_result') {
            return self::grade_algebra($questioncfg, $studentsql, $opts);
        }
        $forbidden = self::validate_safety($studentsql);
        if ($forbidden !== null) {
            return ['fraction' => 0.0, 'passed' => false, 'message' => 'forbidden_sql:' . $forbidden, 'details' => []];
        }

        $constraints = sqltokens::check_constraints(
            $studentsql,
            is_array($opts['requiredClauses'] ?? null) ? $opts['requiredClauses'] : [],
            is_array($opts['forbiddenKeywords'] ?? null) ? $opts['forbiddenKeywords'] : []
        );
        if (!empty($constraints)) {
            return ['fraction' => 0.0, 'passed' => false, 'message' => 'constraints_failed', 'details' => $constraints];
        }

        $base = self::base_sql($questioncfg);
        $ref = (string) ($questioncfg['referencesql'] ?? '');
        $hidden = trim((string) ($questioncfg['hiddenseedsql'] ?? ''));

        if ($mode === 'sql_constraints') {
            $run = self::run_worker(['seedSql' => $base, 'sql' => $studentsql]);
            if (empty($run['ok'])) {
                return ['fraction' => 0.0, 'passed' => false, 'message' => $run['error'] ?? 'sql_error', 'details' => []];
            }
            return ['fraction' => 1.0, 'passed' => true, 'message' => 'ok', 'details' => []];
        }

        if ($mode === 'db_tests') {
            return self::grade_db_tests($base, $studentsql, $opts);
        }

        if ($mode === 'ddl_schema') {
            return self::grade_ddl($base, $studentsql, $opts);
        }

        if ($mode === 'dml_state') {
            return self::grade_dml($base, $studentsql, $ref, $opts);
        }

        // Default: select_result (+ optional anti-hardcode hidden seed pass).
        return self::grade_select($base, $studentsql, $ref, $hidden, $opts);
    }

    /** @var callable|null Replaces the run on the CodeLab runner (tests): fn(string $program): array with status, stdout, stderr. */
    public static $sqlrunner = null;

    /**
     * Whether SQL can run on the CodeLab runner (plugin tiny_codelab, a runner with SQL set up).
     *
     * @return bool
     */
    public static function runner_available(): bool {
        if (self::$sqlrunner !== null) {
            return true;
        }
        if (!class_exists('\tiny_codelab\local\runner_client') || !class_exists('\tiny_codelab\local\interactive')) {
            return false;
        }
        $client = new \tiny_codelab\local\runner_client();
        return $client->is_configured() && in_array('mysql', \tiny_codelab\local\interactive::languages(), true);
    }

    /**
     * Run one MariaDB program on the CodeLab runner.
     *
     * @param string $program
     * @param string $setup With steps: SQL that prepares the database
     * @param array|null $steps Steps of practice accounts (runner 0.32.1 and newer), run in place of the program
     * @return array status, stdout, stderr
     */
    private static function run_on_runner(string $program, string $setup = '', ?array $steps = null): array {
        if (self::$sqlrunner !== null) {
            return (self::$sqlrunner)($program, $setup, $steps);
        }
        $client = new \tiny_codelab\local\runner_client();
        return $client->run('mysql', $program, '', [], '', '', $setup, $steps);
    }

    /**
     * Whether the installed tiny_codelab passes steps of practice accounts to the runner.
     *
     * @return bool
     */
    public static function steps_available(): bool {
        if (self::$sqlrunner !== null) {
            return true;
        }
        if (!self::runner_available()) {
            return false;
        }
        return (new \ReflectionMethod('\tiny_codelab\local\runner_client', 'run'))->getNumberOfParameters() >= 8;
    }

    /**
     * Grade grants of practice accounts: the student's GRANT and REVOKE statements become steps, then the checks of
     * gradingconfig {checks: [{as, sql}], hiddenChecks: [...]} run as the accounts; the fraction is the part of the
     * checks which end like the same checks after the reference script (the output, or no output when the check fails).
     *
     * @param array $questioncfg
     * @param string $studentsql
     * @param array $opts
     * @return array
     */
    private static function grade_grants(array $questioncfg, string $studentsql, array $opts): array {
        $fail = fn(string $message) => ['fraction' => 0.0, 'passed' => false, 'message' => $message, 'details' => []];
        if (!self::steps_available()) {
            return $fail('env_unavailable:runner');
        }
        $checks = [];
        $listed = array_merge(
            is_array($opts['checks'] ?? null) ? $opts['checks'] : [],
            is_array($opts['hiddenChecks'] ?? null) ? $opts['hiddenChecks'] : []
        );
        foreach ($listed as $check) {
            $sql = is_array($check) ? trim((string) ($check['sql'] ?? '')) : '';
            if ($sql !== '') {
                $checks[] = ['as' => (string) ($check['as'] ?? ''), 'sql' => rtrim($sql, "; \t\r\n")];
            }
        }
        if (empty($checks)) {
            return $fail('missing_checks');
        }
        $reference = grants::parse((string) ($questioncfg['referencesql'] ?? ''));
        $student = grants::parse($studentsql);
        if (isset($student['error'])) {
            return $fail('grants_' . $student['error']);
        }
        if (isset($reference['error'])) {
            return $fail('reference_error');
        }
        $marker = '@@dblab-' . bin2hex(random_bytes(8)) . ':';
        $steps = function (array $grants) use ($checks, $marker): array {
            $all = $grants['steps'];
            foreach ($checks as $i => $check) {
                // The marker is printed first; "ok" only when the check itself did not fail.
                $step = ['sql' => "SELECT NULL AS '" . $marker . $i . "'; " . $check['sql'] . "; SELECT 'ok' AS dblab_ok;",
                    'continue' => true];
                if ($check['as'] !== '') {
                    $step['as'] = $check['as'];
                }
                $all[] = $step;
            }
            return $all;
        };
        $refsteps = $steps($reference);
        $stusteps = $steps($student);
        if (max(count($refsteps), count($stusteps)) > 20) {
            return $fail('too_many_steps');
        }
        $setup = trim((string) ($questioncfg['customschemasql'] ?? ''));
        $ref = self::run_on_runner('', $setup, $refsteps);
        $refout = self::split_calls((string) ($ref['stdout'] ?? ''), $marker);
        if (count($refout) !== count($checks)) {
            return $fail('reference_error');
        }
        $stu = self::run_on_runner('', $setup, $stusteps);
        $status = (string) ($stu['status'] ?? 'error');
        if (in_array($status, ['notconfigured', 'nolanguage', 'busy', 'ratelimit', 'toolarge'], true)) {
            return $fail('env_unavailable:' . $status);
        }
        $stuout = self::split_calls((string) ($stu['stdout'] ?? ''), $marker);
        $passed = 0;
        foreach ($checks as $i => $unused) {
            if (isset($stuout[$i]) && trim($stuout[$i]) === trim($refout[$i])) {
                $passed++;
            }
        }
        $total = count($checks);
        return [
            'fraction' => round($passed / $total, 4),
            'passed' => $passed === $total,
            'message' => $passed === $total ? 'ok' : "grants_passed:{$passed}/{$total}",
            'details' => ['passed' => $passed, 'total' => $total],
        ];
    }

    /**
     * The outputs of the calls of a run, by number of the call (a call that did not run has none).
     *
     * @param string $stdout
     * @param string $marker text printed before the output of each call
     * @return array<int, string>
     */
    private static function split_calls(string $stdout, string $marker): array {
        // The runner prints a result set as a bordered table: a border, the marker as the header, a border, NULL, a border.
        $border = '(?:\+[-+]+\+\R)?';
        $pattern = '/^' . $border . '\|? *' . preg_quote($marker, '/') . '(\d+) *\|?\R'
            . $border . '\|? *NULL *\|?(?:\R|$)(?:\+[-+]+\+(?:\R|$))?/m';
        $parts = preg_split($pattern, $stdout, -1, PREG_SPLIT_DELIM_CAPTURE);
        $outputs = [];
        // The text before the first marker (the code of the student) is dropped.
        for ($i = 1; $i + 1 < count($parts); $i += 2) {
            $outputs[(int) $parts[$i]] = (string) $parts[$i + 1];
        }
        return $outputs;
    }

    /**
     * The values in the output of a call, without the frame and the headings of the tables: a heading repeats the call.
     *
     * @param string $output Tables as the client of MariaDB prints them
     * @return string
     */
    private static function call_values(string $output): string {
        if (!preg_match('/^\+[-+]+\+/m', $output)) {
            // Without a frame the first line is the heading.
            return trim(preg_replace('/^.*(\R|$)/', '', ltrim($output), 1));
        }
        $rows = preg_replace('/^\+[-+]+\+\R\|.*\|\R\+[-+]+\+$/m', '', $output);
        $rows = preg_replace('/^\+[-+]+\+\s*$/m', '', $rows);
        return trim(preg_replace('/\s+/', ' ', $rows));
    }

    /**
     * Grade a function or a procedure of MariaDB: the student's code defines it, hidden calls tell whether it works.
     *
     * Both the reference and the student's code run after the script of the question, then every call of
     * gradingconfig {calls: [...], hiddenCalls: [...]} prints its output after a marker. The fraction is the part of
     * the calls (visible and hidden) with the same output as the reference. An answer which gives the same result for
     * every call, while the reference does not, solves nothing and gets no marks.
     *
     * @param array $questioncfg
     * @param string $studentsql
     * @param array $opts {calls: string[], hiddenCalls: string[], ignoreRowOrder: bool}
     * @return array
     */
    private static function grade_routine(array $questioncfg, string $studentsql, array $opts): array {
        $fail = fn(string $message) => ['fraction' => 0.0, 'passed' => false, 'message' => $message, 'details' => []];
        if (!self::runner_available()) {
            return $fail('env_unavailable:runner');
        }
        $calls = array_values(array_filter(array_map('trim', array_merge(
            is_array($opts['calls'] ?? null) ? $opts['calls'] : [],
            is_array($opts['hiddenCalls'] ?? null) ? $opts['hiddenCalls'] : []
        ))));
        if (empty($calls)) {
            return $fail('missing_calls');
        }
        $base = trim((string) ($questioncfg['customschemasql'] ?? ''));
        // The marker is random, so the code of the student cannot print the output of a call itself.
        $marker = '@@dblab-' . bin2hex(random_bytes(8)) . ':';
        $program = function (string $code) use ($base, $calls, $marker): string {
            $script = $base . "\n" . $code . "\n";
            foreach ($calls as $i => $call) {
                $script .= "SELECT NULL AS '" . $marker . $i . "';\n" . rtrim($call, "; \t\r\n") . ";\n";
            }
            return $script;
        };
        $ref = self::run_on_runner($program((string) ($questioncfg['referencesql'] ?? '')));
        $refcalls = self::split_calls((string) ($ref['stdout'] ?? ''), $marker);
        if (count($refcalls) !== count($calls)) {
            return $fail('reference_error');
        }
        $stu = self::run_on_runner($program($studentsql));
        $status = (string) ($stu['status'] ?? 'error');
        if (in_array($status, ['notconfigured', 'nolanguage', 'busy', 'ratelimit', 'toolarge'], true)) {
            return $fail('env_unavailable:' . $status);
        }
        $stucalls = self::split_calls((string) ($stu['stdout'] ?? ''), $marker);
        $norm = function (string $text) use ($opts): string {
            $lines = array_map('rtrim', preg_split('/\R/', trim($text)));
            if (!empty($opts['ignoreRowOrder']) && count($lines) > 1) {
                $header = array_shift($lines);
                sort($lines);
                array_unshift($lines, $header);
            }
            return implode("\n", $lines);
        };
        $passed = 0;
        foreach ($calls as $i => $unused) {
            if (isset($stucalls[$i]) && $norm($stucalls[$i]) === $norm($refcalls[$i])) {
                $passed++;
            }
        }
        $total = count($calls);
        if ($passed === 0 && $status !== 'ok') {
            // Nothing ran: the code of the student has an error, which the runner reports.
            $firstline = trim(strtok(trim((string) ($stu['cmpinfo'] ?? '') . "\n" . (string) ($stu['stderr'] ?? '')), "\n"));
            return $fail($firstline !== '' ? $firstline : 'sql_error');
        }
        $isconstant = fn(array $outputs): bool => count(array_unique(array_map([self::class, 'call_values'], $outputs))) === 1;
        if ($passed > 0 && count($stucalls) === $total && $isconstant($stucalls) && !$isconstant($refcalls)) {
            return ['details' => ['passed' => $passed, 'total' => $total]] + $fail('routine_constant');
        }
        return [
            'fraction' => round($passed / $total, 4),
            'passed' => $passed === $total,
            'message' => $passed === $total ? 'ok' : "routine_passed:{$passed}/{$total}",
            'details' => ['passed' => $passed, 'total' => $total],
        ];
    }

    /**
     * Grade a NoSQL answer (documents, key-value or graph).
     *
     * The dataset (customschemasql), then the script of the student (or the reference) run in the engine of filter_dblab
     * on the runner. nosql_result compares what the last statement returns; nosql_state compares what the hidden checks
     * (calls, hiddenCalls) return after the script, so it grades what the script left in the database. The fraction is the
     * part of the compared items which match the reference.
     *
     * @param array $questioncfg
     * @param string $studentsql The script of the student
     * @param array $opts {model: document|kv|graph, dataset: string, calls: string[], hiddenCalls: string[], ignoreRowOrder: bool,
     *     ignoreIds: bool}
     * @param bool $state Compare the checks, not the last statement
     * @return array
     */
    private static function grade_nosql(array $questioncfg, string $studentsql, array $opts, bool $state): array {
        $fail = fn(string $message) => ['fraction' => 0.0, 'passed' => false, 'message' => $message, 'details' => []];
        $model = (string) ($opts['model'] ?? 'document');
        if (!isset(nosql::MODELS[$model])) {
            return $fail('invalid_model');
        }
        $checks = array_values(array_filter(array_map('trim', array_merge(
            is_array($opts['calls'] ?? null) ? $opts['calls'] : [],
            is_array($opts['hiddenCalls'] ?? null) ? $opts['hiddenCalls'] : []
        ))));
        if ($state && empty($checks)) {
            return $fail('missing_calls');
        }
        if (!nosql::runner_available()) {
            return $fail('env_unavailable:runner');
        }
        $setup = trim((string) ($questioncfg['customschemasql'] ?? ''));
        if ($setup === '') {
            $setup = nosql::dataset_script((string) ($opts['dataset'] ?? ''), $model);
        }
        // The marker is random, so the script of the student cannot print a result itself.
        $marker = '@@dblab-' . bin2hex(random_bytes(8)) . ':';
        $ignoreids = !array_key_exists('ignoreIds', $opts) || !empty($opts['ignoreIds']);
        $run = function (string $script) use ($model, $setup, $checks, $marker, $ignoreids): array {
            $ran = nosql::run(nosql::program($model, $setup, $script, $checks, $marker, $ignoreids));
            return [$ran, nosql::decode($ran, $marker)];
        };
        [$refran, $ref] = $run((string) ($questioncfg['referencesql'] ?? ''));
        $refbad = $ref === null || isset($ref['fatal']) || nosql::first_error($ref['script'] ?? []) !== ''
            || ($state && count($ref['checks'] ?? []) !== count($checks));
        if ($refbad) {
            return $fail('reference_error');
        }
        [$stuan, $stu] = $run($studentsql);
        $status = (string) ($stuan['status'] ?? 'error');
        if (in_array($status, ['notconfigured', 'nolanguage', 'busy', 'ratelimit', 'toolarge'], true)) {
            return $fail('env_unavailable:' . $status);
        }
        if ($stu === null || isset($stu['fatal'])) {
            return $fail('nosql_failed');
        }
        $error = nosql::first_error($stu['script'] ?? []);
        if ($error !== '') {
            return $fail($error);
        }
        $order = !empty($opts['ignoreRowOrder']);
        if ($state) {
            $passed = 0;
            foreach ($checks as $i => $unused) {
                $mine = $stu['checks'][$i] ?? null;
                if ($mine !== null && nosql::canonical($mine, $order) === nosql::canonical($ref['checks'][$i], $order)) {
                    $passed++;
                }
            }
            $total = count($checks);
        } else {
            $last = fn(array $r): array => $r['script'] === [] ? [] : [end($r['script'])];
            $passed = nosql::canonical($last($stu), $order) === nosql::canonical($last($ref), $order) ? 1 : 0;
            $total = 1;
        }
        return [
            'fraction' => round($passed / $total, 4),
            'passed' => $passed === $total,
            'message' => $passed === $total ? 'ok' : ($state ? "nosql_passed:{$passed}/{$total}" : 'wrong_result'),
            'details' => ['passed' => $passed, 'total' => $total],
        ];
    }

    /**
     * Grade a conceptual ER model: the answer is the er-v1 JSON of the editor, the reference the model of the teacher.
     * The fraction is the part of the items (entities, attributes, keys, relationships, cardinalities, participation,
     * generalizations) that the student's model has as the teacher's does.
     *
     * @param array $questioncfg
     * @param string $answer
     * @param array $opts {synonyms: {name: [alias, ...]}}
     * @return array
     */
    private static function grade_er(array $questioncfg, string $answer, array $opts): array {
        $fail = fn(string $message) => ['fraction' => 0.0, 'passed' => false, 'message' => $message, 'details' => []];
        $teacher = json_decode((string) ($questioncfg['referencesql'] ?? ''), true);
        if (!ermodel::is_model($teacher) || empty($teacher['entities'])) {
            return $fail('reference_error');
        }
        $student = json_decode($answer, true);
        if (!ermodel::is_model($student)) {
            return $fail('invalid_model');
        }
        $result = ermodel::compare($teacher, $student, is_array($opts['synonyms'] ?? null) ? $opts['synonyms'] : []);
        $parts = [];
        foreach ($result['groups'] as $group => [$matched, $total]) {
            $parts['er_' . $group] = $matched === $total;
        }
        $passed = $result['matched'] === $result['total'];
        return [
            'fraction' => round($result['matched'] / max(1, $result['total']), 4),
            'passed' => $passed,
            'message' => $passed ? 'ok' : "er_passed:{$result['matched']}/{$result['total']}",
            'details' => ['passed' => $result['matched'], 'total' => $result['total'], 'parts' => $parts],
        ];
    }

    /**
     * The script which builds the database of a question.
     *
     * @param array $questioncfg {dataset, customschemasql}
     * @return string
     */
    private static function base_sql(array $questioncfg): string {
        $base = trim((string) ($questioncfg['customschemasql'] ?? ''));
        return $base !== '' ? $base : datasets::get_sql((string) ($questioncfg['dataset'] ?? 'skola'));
    }

    /**
     * Compare the results of two queries, on the public data and then also with the hidden rows.
     *
     * @param string $base
     * @param string $studentsql
     * @param string $ref
     * @param string $hidden
     * @param array $opts
     * @return array
     */
    private static function grade_select(string $base, string $studentsql, string $ref, string $hidden, array $opts): array {
        $pubref = self::run_worker(['seedSql' => $base, 'sql' => $ref]);
        $pubstu = self::run_worker(['seedSql' => $base, 'sql' => $studentsql]);
        if (empty($pubstu['ok'])) {
            return ['fraction' => 0.0, 'passed' => false, 'message' => $pubstu['error'] ?? 'sql_error', 'details' => []];
        }
        if (empty($pubref['ok'])) {
            return ['fraction' => 0.0, 'passed' => false, 'message' => 'reference_error', 'details' => []];
        }
        $pubcmp = self::compare_results($pubref['result'], $pubstu['result'], $opts);
        if (!$pubcmp['match']) {
            return [
                'fraction' => 0.0,
                'passed' => false,
                'message' => $pubcmp['reason'],
                'details' => [
                    'public' => false,
                    'expected' => $pubref['result'],
                    'actual' => $pubstu['result'],
                ],
            ];
        }

        if ($hidden !== '') {
            $hidseed = $base . "\n" . $hidden;
            $hidref = self::run_worker(['seedSql' => $hidseed, 'sql' => $ref]);
            $hidstu = self::run_worker(['seedSql' => $hidseed, 'sql' => $studentsql]);
            if (empty($hidstu['ok'])) {
                return [
                    'fraction' => 0.5,
                    'passed' => false,
                    'message' => $hidstu['error'] ?? 'hidden_error',
                    'details' => ['public' => true, 'hidden' => false],
                ];
            }
            $hidcmp = self::compare_results($hidref['result'], $hidstu['result'], $opts);
            if (!$hidcmp['match']) {
                return [
                    'fraction' => 0.5,
                    'passed' => false,
                    'message' => 'hidden_' . $hidcmp['reason'],
                    'details' => ['public' => true, 'hidden' => false],
                ];
            }
        }

        return ['fraction' => 1.0, 'passed' => true, 'message' => 'ok', 'details' => ['public' => true, 'hidden' => true]];
    }

    /**
     * Grade a relational algebra expression by the result of its translation.
     *
     * The reference is an expression too, or an SQL query whose result is taken as a set.
     *
     * @param array $questioncfg
     * @param string $answer Expression of the student
     * @param array $opts
     * @return array
     */
    private static function grade_algebra(array $questioncfg, string $answer, array $opts): array {
        $base = self::base_sql($questioncfg);
        $run = self::run_worker(['seedSql' => $base, 'sql' => '', 'introspect' => true]);
        if (empty($run['ok'])) {
            return ['fraction' => 0.0, 'passed' => false, 'message' => 'reference_error', 'details' => []];
        }
        $schema = [];
        foreach (($run['views'] ?? []) as $name => $columns) {
            $schema[$name] = ['name' => (string) $name, 'columns' => $columns];
        }
        foreach (($run['schema'] ?? []) as $name => $table) {
            $schema[$name] = ['name' => $table['name'], 'columns' => array_column($table['columns'], 'name')];
        }
        try {
            $studentsql = relalg::to_sql($answer, $schema);
        } catch (relalg_exception $e) {
            return ['fraction' => 0.0, 'passed' => false, 'message' => 'ra_error:' . $e->getMessage(), 'details' => []];
        }
        $reference = (string) ($questioncfg['referencesql'] ?? '');
        try {
            if (preg_match('/^(\s|--[^\n]*\n)*(select|with)\b(?!\s*[\[{])/i', $reference)) {
                // A comment after the last semicolon is not a statement.
                $statements = array_filter(sqltokens::split_statements($reference), fn($s) => (bool) sqltokens::tokenize($s));
                $reference = "SELECT DISTINCT * FROM (\n" . end($statements) . "\n)";
            } else {
                $reference = relalg::to_sql($reference, $schema);
            }
        } catch (relalg_exception $e) {
            return ['fraction' => 0.0, 'passed' => false, 'message' => 'reference_error', 'details' => []];
        }
        // Relations have no order.
        $opts['strictRowOrder'] = false;
        $hidden = trim((string) ($questioncfg['hiddenseedsql'] ?? ''));
        return self::grade_select($base, $studentsql, $reference, $hidden, $opts);
    }

    /**
     * Grade candidate keys, normal form and decomposition of a relation.
     *
     * @param array $opts {relation: string, fds: string, ask?: string[]}
     * @param string $answer JSON {keys, nf, decomposition}
     * @return array
     */
    private static function grade_normalization(array $opts, string $answer): array {
        try {
            $relation = normalize::parse_relation((string) ($opts['relation'] ?? ''));
            $attributes = $relation['attributes'];
            $dependencies = normalize::parse_dependencies($attributes, (string) ($opts['fds'] ?? ''));
        } catch (\InvalidArgumentException $e) {
            return ['fraction' => 0.0, 'passed' => false, 'message' => 'reference_error', 'details' => []];
        }
        $given = json_decode($answer, true);
        $given = is_array($given) ? $given : [];
        $all = (1 << count($attributes)) - 1;
        $parts = [];
        foreach (self::asked_parts($opts) as $part) {
            $text = trim((string) ($given[$part] ?? ''));
            try {
                if ($text === '') {
                    $parts[$part] = false;
                } else if ($part === 'keys') {
                    $keys = normalize::candidate_keys($all, $dependencies);
                    sort($keys);
                    $parts[$part] = normalize::parse_keys($attributes, $text) === $keys;
                } else if ($part === 'nf') {
                    $parts[$part] = strtoupper($text) === normalize::normal_form($all, $dependencies);
                } else {
                    $decomposition = normalize::parse_decomposition($attributes, $text);
                    $parts[$part] = normalize::is_good_decomposition(count($attributes), $decomposition, $dependencies);
                }
            } catch (\InvalidArgumentException $e) {
                $parts[$part] = false;
            }
        }
        $passed = count(array_filter($parts));
        $total = count($parts);
        return [
            'fraction' => round($passed / $total, 4),
            'passed' => $passed === $total,
            'message' => $passed === $total ? 'ok' : "normalization_passed:{$passed}/{$total}",
            'details' => ['parts' => $parts],
        ];
    }

    /**
     * The parts a normalisation question asks for: keys, nf and decomposition.
     *
     * @param array $opts {ask?: string[]}
     * @return string[]
     */
    public static function asked_parts(array $opts): array {
        $all = ['keys', 'nf', 'decomposition'];
        $asked = array_values(array_intersect($all, is_array($opts['ask'] ?? null) ? $opts['ask'] : $all));
        return $asked ?: $all;
    }

    /**
     * Grade a DML question (INSERT/UPDATE/DELETE) by comparing verification queries after execution.
     *
     * @param string $seed
     * @param string $studentsql
     * @param string $refsql
     * @param array $opts
     * @return array
     */
    private static function grade_dml(string $seed, string $studentsql, string $refsql, array $opts): array {
        $vqs = is_array($opts['verificationQueries'] ?? null) ? $opts['verificationQueries'] : [];
        if (empty($vqs)) {
            return ['fraction' => 0.0, 'passed' => false, 'message' => 'missing_verification_queries', 'details' => []];
        }
        $job = ['seedSql' => $seed, 'verifyQueries' => $vqs, 'actionSql' => (string) ($opts['actionSql'] ?? '')];
        $refrun = self::run_worker($job + ['sql' => $refsql]);
        $sturun = self::run_worker($job + ['sql' => $studentsql]);
        if (empty($sturun['ok'])) {
            return ['fraction' => 0.0, 'passed' => false, 'message' => $sturun['error'] ?? 'sql_error', 'details' => []];
        }
        $passed = 0;
        $total = count($vqs);
        for ($i = 0; $i < $total; $i++) {
            $cmp = self::compare_results($refrun['verifyResults'][$i] ?? [], $sturun['verifyResults'][$i] ?? [], $opts);
            if ($cmp['match']) {
                $passed++;
            }
        }
        $fraction = $total > 0 ? round($passed / $total, 4) : 0.0;
        return [
            'fraction' => $fraction,
            'passed' => $passed === $total,
            'message' => $passed === $total ? 'ok' : "dml_passed:{$passed}/{$total}",
            'details' => ['passed' => $passed, 'total' => $total],
        ];
    }

    /**
     * Grade unit tests written by the student. Tests that fail on the correct schema earn nothing; every broken variant
     * of the teacher must be caught by at least one of the others (it fails on that variant).
     *
     * @param string $base Correct schema and data
     * @param string $studentsql Script of tests
     * @param array $opts {broken: string[]} SQL scripts of the broken variants
     * @return array
     */
    private static function grade_db_tests(string $base, string $studentsql, array $opts): array {
        $broken = array_values(array_filter(array_map('strval', (array) ($opts['broken'] ?? [])), fn($b) => trim($b) !== ''));
        if (!$broken) {
            return ['fraction' => 0.0, 'passed' => false, 'message' => 'missing_broken', 'details' => []];
        }
        $read = dbtests::parse($studentsql);
        if ($read['error'] !== '') {
            return ['fraction' => 0.0, 'passed' => false, 'message' => 'dbtests_syntax:' . $read['error'], 'details' => []];
        }
        foreach ($read['tests'] as $test) {
            $forbidden = self::validate_safety($test['action'] . ";\n" . $test['check']);
            if ($forbidden !== null) {
                return ['fraction' => 0.0, 'passed' => false, 'message' => 'forbidden_sql:' . $forbidden, 'details' => []];
            }
        }
        $run = self::run_worker(
            ['dbTests' => ['variants' => array_merge([$base], $broken), 'tests' => $read['tests']]],
            sqlite_process::TIMEOUT_SEC * 4
        );
        if (empty($run['ok'])) {
            return ['fraction' => 0.0, 'passed' => false, 'message' => $run['error'] ?? 'sql_error', 'details' => []];
        }
        $correct = $run['dbTests'][0];
        $valid = [];
        foreach ($correct as $i => $result) {
            if (!empty($result['passed'])) {
                $valid[] = $i;
            }
        }
        $caught = 0;
        foreach (array_slice($run['dbTests'], 1) as $variant) {
            foreach ($valid as $i) {
                if (empty($variant[$i]['passed'])) {
                    $caught++;
                    break;
                }
            }
        }
        $total = count($broken);
        $invalid = count($correct) - count($valid);
        $fraction = round($caught / $total, 4);
        return [
            'fraction' => $fraction,
            'passed' => $caught === $total && $invalid === 0,
            'message' => $caught === $total && $invalid === 0 ? 'ok' : "dbtests_caught:{$caught}/{$total};invalid:{$invalid}",
            'details' => ['caught' => $caught, 'total' => $total, 'invalid' => $invalid],
        ];
    }

    /**
     * Grade a DDL question (tables, indexes, views and triggers) by introspecting the resulting schema.
     *
     * Columns of a view which were not asked for are one failed check, unless the view has "extraColumns": true.
     *
     * @param string $seed
     * @param string $studentsql
     * @param array $opts {expectedTables: array, expectedViews: array, expectedTriggers: array}
     * @return array
     */
    private static function grade_ddl(string $seed, string $studentsql, array $opts): array {
        $run = self::run_worker(['seedSql' => $seed, 'sql' => $studentsql, 'introspect' => true]);
        if (empty($run['ok'])) {
            return ['fraction' => 0.0, 'passed' => false, 'message' => $run['error'] ?? 'sql_error', 'details' => []];
        }
        $schema = $run['schema'] ?? [];
        $expected = is_array($opts['expectedTables'] ?? null) ? $opts['expectedTables'] : [];
        $expviews = is_array($opts['expectedViews'] ?? null) ? $opts['expectedViews'] : [];
        $exptriggers = is_array($opts['expectedTriggers'] ?? null) ? $opts['expectedTriggers'] : [];
        if (empty($expected) && empty($expviews) && empty($exptriggers)) {
            return ['fraction' => 1.0, 'passed' => true, 'message' => 'ok', 'details' => []];
        }
        $checks = 0;
        $passed = 0;
        foreach ($expected as $spec) {
            $tkey = strtolower((string) ($spec['name'] ?? ''));
            $checks++;
            if (!isset($schema[$tkey])) {
                continue;
            }
            $passed++;
            $cols = [];
            foreach ($schema[$tkey]['columns'] as $c) {
                $cols[strtolower($c['name'])] = $c;
            }
            foreach (($spec['columns'] ?? []) as $colspec) {
                $checks++;
                $cname = strtolower((string) ($colspec['name'] ?? $colspec));
                if (!isset($cols[$cname])) {
                    continue;
                }
                if (is_array($colspec) && !empty($colspec['pk']) && empty($cols[$cname]['pk'])) {
                    continue;
                }
                if (is_array($colspec) && !empty($colspec['notNull']) && empty($cols[$cname]['notnull'])) {
                    continue;
                }
                $passed++;
            }
            foreach (($spec['foreignKeys'] ?? []) as $fkspec) {
                $checks++;
                $wantcol = strtolower((string) ($fkspec['column'] ?? ''));
                $wantref = strtolower((string) ($fkspec['refTable'] ?? ''));
                $hit = false;
                foreach ($schema[$tkey]['foreignKeys'] as $fk) {
                    if (strtolower($fk['from']) === $wantcol && strtolower($fk['table']) === $wantref) {
                        $hit = true;
                        break;
                    }
                }
                if ($hit) {
                    $passed++;
                }
            }
            foreach (($spec['indexes'] ?? []) as $indexspec) {
                $checks++;
                if (self::has_index($schema[$tkey]['indexes'] ?? [], (array) $indexspec)) {
                    $passed++;
                }
            }
        }
        foreach ($expviews as $spec) {
            $checks++;
            $vkey = strtolower((string) ($spec['name'] ?? ''));
            if (!isset($run['views'][$vkey])) {
                continue;
            }
            $passed++;
            foreach (($spec['columns'] ?? []) as $column) {
                $checks++;
                if (in_array(strtolower((string) $column), $run['views'][$vkey], true)) {
                    $passed++;
                }
            }
            $asked = array_map(fn($column) => strtolower((string) $column), $spec['columns'] ?? []);
            if ($asked && empty($spec['extraColumns']) && array_diff($run['views'][$vkey], $asked)) {
                $checks++;
            }
        }
        foreach ($exptriggers as $spec) {
            $checks++;
            if (self::has_trigger($run['triggers'] ?? [], (array) $spec)) {
                $passed++;
            }
        }
        $fraction = $checks > 0 ? round($passed / $checks, 4) : 1.0;
        return [
            'fraction' => $fraction,
            'passed' => $passed === $checks,
            'message' => $passed === $checks ? 'ok' : "ddl_passed:{$passed}/{$checks}",
            'details' => ['passed' => $passed, 'total' => $checks],
        ];
    }

    /**
     * Whether one of the indexes of a table covers exactly the wanted columns, in their order.
     *
     * @param array $indexes Indexes reported by the worker
     * @param array $spec {columns: string[], unique?: bool}
     * @return bool
     */
    private static function has_index(array $indexes, array $spec): bool {
        $wanted = array_map(fn($c) => strtolower((string) $c), array_values((array) ($spec['columns'] ?? [])));
        foreach ($indexes as $index) {
            if ($index['columns'] === $wanted && (empty($spec['unique']) || !empty($index['unique']))) {
                return true;
            }
        }
        return false;
    }

    /**
     * Whether some trigger matches every property given in the specification.
     *
     * @param array $triggers Triggers reported by the worker
     * @param array $spec {name?: string, table?: string, timing?: string, event?: string}
     * @return bool
     */
    private static function has_trigger(array $triggers, array $spec): bool {
        foreach ($triggers as $trigger) {
            foreach (['name', 'table', 'timing', 'event'] as $key) {
                if (isset($spec[$key]) && strcasecmp((string) $spec[$key], $trigger[$key]) !== 0) {
                    continue 2;
                }
            }
            return true;
        }
        return false;
    }
}
