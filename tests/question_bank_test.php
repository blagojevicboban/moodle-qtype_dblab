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
 * PHPUnit tests for the example question banks in examples/.
 *
 * @package    qtype_dblab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_dblab;

use qtype_dblab\local\nosql;
use qtype_dblab\local\verifier;

/**
 * Every shipped example question must be well formed and its reference must pass its own grading.
 *
 * @package    qtype_dblab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_dblab\local\verifier
 */
final class question_bank_test extends \advanced_testcase {
    protected function tearDown(): void {
        nosql::$runner = null;
        parent::tearDown();
    }

    /**
     * Each example question is graded as correct with its own reference answer.
     */
    public function test_references_pass(): void {
        $env = verifier::check_environment();
        if (!$env['available']) {
            $this->markTestSkipped('SQLite verifier environment unavailable: ' . $env['reason']);
        }
        $files = glob(__DIR__ . '/../examples/*/*.xml');
        $this->assertNotEmpty($files);
        $count = 0;
        foreach ($files as $file) {
            $xml = simplexml_load_file($file);
            $this->assertNotFalse($xml, $file);
            foreach ($xml->question as $question) {
                if ((string) $question['type'] !== 'dblab') {
                    continue;
                }
                $mode = (string) $question->gradingmode;
                $cfg = [
                    'dataset' => (string) $question->dataset,
                    'customschemasql' => (string) $question->customschemasql,
                    'gradingmode' => $mode,
                    'referencesql' => (string) $question->referencesql,
                    'hiddenseedsql' => (string) $question->hiddenseedsql,
                    'gradingconfig' => (string) $question->gradingconfig,
                ];
                $name = basename($file) . ': ' . (string) $question->name->text;
                $this->assertNotNull(json_decode($cfg['gradingconfig']), $name);
                if ($mode === 'normalization') {
                    // The reference of a normalisation question is its own correct response.
                    $this->assertNotEmpty(json_decode($cfg['gradingconfig'], true)['relation'] ?? '', $name);
                } else if ($mode === 'db_tests') {
                    $this->assertNotEmpty(json_decode($cfg['gradingconfig'], true)['broken'] ?? [], $name);
                } else if (in_array($mode, ['routine_result', 'grants_state', 'nosql_result', 'nosql_state'], true)) {
                    // These run on the CodeLab runner: only the configuration is checked here.
                    $this->assertNotEmpty($cfg['referencesql'], $name);
                    if ($mode === 'nosql_result' || $mode === 'nosql_state') {
                        $opts = json_decode($cfg['gradingconfig'], true);
                        $this->assertContains($opts['model'] ?? '', ['document', 'kv', 'graph'], $name);
                    }
                } else {
                    $res = verifier::grade($cfg, $cfg['referencesql']);
                    $this->assertTrue($res['passed'], $name . ' - ' . $res['message']);
                }
                $count++;
            }
        }
        $this->assertGreaterThan(10, $count);
    }

    /**
     * The questions of the example banks with one of the grading modes.
     *
     * @param string[] $modes
     * @return array<string, array> file and name of the question => configuration for the verifier, and the text
     */
    private static function questions(array $modes): array {
        $found = [];
        foreach (glob(__DIR__ . '/../examples/*/*.xml') as $file) {
            foreach (simplexml_load_file($file)->question as $question) {
                if (!in_array((string) $question->gradingmode, $modes, true)) {
                    continue;
                }
                $cfg = ['text' => (string) $question->questiontext->text];
                $fields = ['dataset', 'customschemasql', 'gradingmode', 'referencesql', 'hiddenseedsql', 'gradingconfig'];
                foreach ($fields as $field) {
                    $cfg[$field] = (string) $question->$field;
                }
                $found[basename(dirname($file)) . '/' . basename($file) . ': ' . $question->name->text] = $cfg;
            }
        }
        return $found;
    }

    /**
     * The calls of the questions about a sum have different correct results.
     */
    public function test_routine_calls_differ(): void {
        $found = 0;
        foreach (self::questions(['routine_result']) as $name => $cfg) {
            if (!str_contains($cfg['referencesql'], 'RETURN a + b')) {
                continue;
            }
            $opts = json_decode($cfg['gradingconfig'], true);
            $sums = [];
            foreach (array_merge($opts['calls'], $opts['hiddenCalls']) as $call) {
                $this->assertSame(1, preg_match('/\((-?\d+), (-?\d+)\)/', $call, $m), $name);
                $sums[] = $m[1] + $m[2];
            }
            $this->assertSame($sums, array_unique($sums), $name);
            $found++;
        }
        $this->assertSame(2, $found);
    }

    /**
     * A query with the right columns and no rows must not pass: the correct result of a question may not be empty.
     */
    public function test_empty_result_fails(): void {
        $env = verifier::check_environment();
        if (!$env['available']) {
            $this->markTestSkipped('SQLite verifier environment unavailable: ' . $env['reason']);
        }
        $questions = self::questions(['select_result', 'ra_result']);
        $this->assertNotEmpty($questions);
        $passed = [];
        foreach ($questions as $name => $cfg) {
            $reference = rtrim($cfg['referencesql'], "; \n");
            $empty = $cfg['gradingmode'] === 'ra_result' ? "({$reference}) − ({$reference})"
                : "SELECT * FROM ({$reference}) WHERE 1 = 0";
            // The extra clauses some questions ask for are not the subject here.
            $cfg['gradingconfig'] = json_encode(array_diff_key(
                json_decode($cfg['gradingconfig'], true) ?: [],
                ['requiredClauses' => 1, 'forbiddenKeywords' => 1]
            ) ?: new \stdClass());
            $res = verifier::grade($cfg, $empty);
            if ($res['passed']) {
                $passed[] = $name;
            } else {
                $this->assertStringStartsWith('row_', $res['message'], $name);
            }
        }
        $this->assertSame([], $passed);
    }

    /**
     * The NoSQL references work on their datasets, and a script which finds and changes nothing does not pass.
     */
    public function test_nosql_references(): void {
        $probe = @shell_exec('node --version 2>&1');
        if (!is_string($probe) || !preg_match('/^v\d+/', trim($probe))) {
            $this->markTestSkipped('node is not installed');
        }
        nosql::$runner = function (string $code, array $files): array {
            $dir = make_request_directory();
            file_put_contents($dir . '/prog.js', $code);
            foreach ($files as $file) {
                file_put_contents($dir . '/' . $file['name'], $file['text']);
            }
            $out = shell_exec('cd ' . escapeshellarg($dir) . ' && node prog.js 2>&1');
            return ['status' => 'ok', 'stdout' => (string) $out, 'stderr' => ''];
        };
        $nothing = [
            'document' => "db.nothing.find({}, {_id: 0})",
            'kv' => 'ZREVRANGE nothing 0 2 WITHSCORES',
            'graph' => 'MATCH (n:Nothing) RETURN n.name',
        ];
        $questions = self::questions(['nosql_result', 'nosql_state']);
        $this->assertNotEmpty($questions);
        $passed = [];
        foreach ($questions as $name => $cfg) {
            $res = verifier::grade($cfg, $cfg['referencesql']);
            $this->assertTrue($res['passed'], $name . ' - ' . $res['message']);
            $res = verifier::grade($cfg, $nothing[json_decode($cfg['gradingconfig'], true)['model']]);
            if ($res['fraction'] > 0) {
                $passed[] = $name . ' ' . $res['fraction'];
            }
        }
        $this->assertSame([], $passed);
    }

    /**
     * An ER question names every attribute which is graded.
     */
    public function test_er_questions_name_the_attributes(): void {
        $questions = self::questions(['er_model']);
        $this->assertNotEmpty($questions);
        $missing = [];
        foreach ($questions as $name => $cfg) {
            $model = json_decode($cfg['referencesql'], true);
            foreach (array_merge($model['entities'], $model['relationships']) as $element) {
                foreach ($element['attributes'] as $attribute) {
                    if (!str_contains($cfg['text'], '<code>' . $attribute['name'] . '</code>')) {
                        $missing[] = "{$name}: {$element['name']}.{$attribute['name']}";
                    }
                }
            }
        }
        $this->assertSame([], $missing);
    }
}
