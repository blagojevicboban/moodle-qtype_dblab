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
}
