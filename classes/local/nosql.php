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
 * Grading of NoSQL answers (documents, key-value, graph) on the CodeLab runner.
 *
 * The engine of filter_dblab is a JavaScript program, so it is not ported to PHP: the same code (one generated bundle
 * per model, classes/local/nosql/*_bundle.mjs) runs on the runner as a Node.js program. The program runs the dataset,
 * then the script of the student, then the hidden checks, and prints the results as JSON after a random marker.
 *
 * @package    qtype_dblab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_dblab\local;

/**
 * Builds and compares the runs of the NoSQL engine.
 *
 * @package    qtype_dblab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class nosql {
    /** @var string[] Models and the bundle (a file of the runner run) and class of each. */
    const MODELS = ['document' => 'mongo', 'kv' => 'kv', 'graph' => 'graph'];

    /** @var callable|null Replaces the run on the runner (tests): fn(string $code, array $files): array status, stdout, stderr. */
    public static $runner = null;

    /**
     * Whether JavaScript can run on the CodeLab runner (plugin tiny_codelab).
     *
     * @return bool
     */
    public static function runner_available(): bool {
        if (self::$runner !== null) {
            return true;
        }
        if (!class_exists('\tiny_codelab\local\runner_client') || !class_exists('\tiny_codelab\local\interactive')) {
            return false;
        }
        $client = new \tiny_codelab\local\runner_client();
        return $client->is_configured() && in_array('javascript', \tiny_codelab\local\interactive::languages(), true);
    }

    /**
     * The script of a dataset of filter_dblab (generated into nosql/datasets.json).
     *
     * @param string $id Id of the dataset, such as skola_doc
     * @param string $model document, kv or graph
     * @return string The script, empty when the dataset does not exist or belongs to another model
     */
    public static function dataset_script(string $id, string $model): string {
        $all = json_decode((string) file_get_contents(__DIR__ . '/nosql/datasets.json'), true);
        $dataset = $all[$id] ?? null;
        return is_array($dataset) && $dataset['model'] === $model ? (string) $dataset['script'] : '';
    }

    /**
     * The program for the runner and its input files.
     *
     * @param string $model document, kv or graph
     * @param string $setup Script of the dataset
     * @param string $script Script of the student or of the reference
     * @param string[] $checks Scripts run after the script, each printed on its own
     * @param string $marker Random text before the JSON result
     * @param bool $ignoreids Show the generated ids of documents as a placeholder
     * @return array {code: string, files: array}
     */
    public static function program(
        string $model,
        string $setup,
        string $script,
        array $checks,
        string $marker,
        bool $ignoreids = true
    ): array {
        $bundle = self::MODELS[$model] . '_bundle.mjs';
        $job = json_encode([
            'model' => $model, 'setup' => $setup, 'script' => $script, 'checks' => array_values($checks),
            'marker' => $marker, 'ignoreIds' => $ignoreids,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG);
        $classes = ['document' => 'MongoDatabase', 'kv' => 'KvDatabase', 'graph' => 'GraphDatabase'];
        $code = <<<JS
const job = {$job};
const clean = (v) => {
    if (Array.isArray(v)) {
        return v.map(clean);
    }
    if (v && typeof v === 'object') {
        const keys = Object.keys(v);
        if (job.ignoreIds && keys.length === 1 && keys[0] === 'hex') {
            return '<id>';
        }
        return Object.fromEntries(keys.sort().map((k) => [k, clean(v[k])]));
    }
    return v;
};
const run = (db, text) => {
    try {
        return db.run(text).map((r) => clean({kind: r.kind, value: r.value, docs: r.docs, text: r.text, rows: r.rows,
            columns: r.columns, stats: r.stats, message: r.message}));
    } catch (e) {
        return [{kind: 'error', message: String(e && e.message || e)}];
    }
};
import('./{$bundle}').then((mod) => {
    const db = new mod.{$classes[$model]}();
    const out = {setup: run(db, job.setup)};
    out.script = run(db, job.script);
    out.checks = job.checks.map((c) => run(db, c));
    console.log(job.marker + JSON.stringify(out));
}).catch((e) => {
    console.log(job.marker + JSON.stringify({fatal: String(e && e.message || e)}));
});
JS;
        $text = file_get_contents(__DIR__ . '/nosql/' . $bundle);
        return ['code' => $code, 'files' => [['name' => $bundle, 'text' => $text]]];
    }

    /**
     * Run one program on the runner.
     *
     * @param array $program From {@see program()}
     * @return array status, stdout, stderr
     */
    public static function run(array $program): array {
        if (self::$runner !== null) {
            return (self::$runner)($program['code'], $program['files']);
        }
        $client = new \tiny_codelab\local\runner_client();
        return $client->run('javascript', $program['code'], '', $program['files']);
    }

    /**
     * The result which a program printed.
     *
     * @param array $ran Answer of the runner
     * @param string $marker
     * @return array|null The decoded result, or null when the program printed none
     */
    public static function decode(array $ran, string $marker): ?array {
        $pos = strrpos((string) ($ran['stdout'] ?? ''), $marker);
        if ($pos === false) {
            return null;
        }
        $line = strtok(substr((string) $ran['stdout'], $pos + strlen($marker)), "\n");
        $data = json_decode((string) $line, true);
        return is_array($data) ? $data : null;
    }

    /**
     * The text of the results of statements, as compared.
     *
     * @param array $results Results of the statements
     * @param bool $ignoreorder Sort the documents or rows of every result
     * @return string
     */
    public static function canonical(array $results, bool $ignoreorder): string {
        if ($ignoreorder) {
            foreach ($results as &$result) {
                foreach (['docs', 'rows'] as $key) {
                    if (is_array($result[$key] ?? null)) {
                        $items = array_map(fn($x) => json_encode($x, JSON_UNESCAPED_UNICODE), $result[$key]);
                        sort($items);
                        $result[$key] = $items;
                    }
                }
            }
            unset($result);
        }
        return json_encode($results, JSON_UNESCAPED_UNICODE);
    }

    /**
     * The first error among results of statements.
     *
     * @param array $results
     * @return string Message of the error, or an empty string
     */
    public static function first_error(array $results): string {
        foreach ($results as $result) {
            if (($result['kind'] ?? '') === 'error') {
                return (string) ($result['message'] ?? 'error');
            }
        }
        return '';
    }
}
