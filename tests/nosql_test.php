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
 * Tests of the NoSQL grading modes. The CodeLab runner is replaced by the local node binary, which runs the same
 * program and input files, so the generated engine bundles are exercised for real.
 *
 * @package    qtype_dblab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_dblab;

use qtype_dblab\local\nosql;
use qtype_dblab\local\verifier;

/**
 * Tests of the NoSQL grading modes.
 *
 * @package    qtype_dblab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_dblab\local\nosql
 */
final class nosql_test extends \advanced_testcase {
    /**
     * Run the program with node in a temporary folder (as the runner does), skip when node is missing.
     */
    private function use_node(): void {
        $probe = @shell_exec('node --version 2>&1');
        if (!is_string($probe) || !preg_match('/^v\d+/', trim($probe))) {
            $this->markTestSkipped('node is not installed');
        }
        nosql::$runner = function (string $code, array $files): array {
            $dir = sys_get_temp_dir() . '/dblab_nosql_' . bin2hex(random_bytes(6));
            mkdir($dir);
            file_put_contents($dir . '/prog.js', $code);
            foreach ($files as $file) {
                file_put_contents($dir . '/' . $file['name'], $file['text']);
            }
            $out = shell_exec('cd ' . escapeshellarg($dir) . ' && node prog.js 2>&1');
            array_map('unlink', glob($dir . '/*'));
            rmdir($dir);
            return ['status' => 'ok', 'stdout' => (string) $out, 'stderr' => ''];
        };
    }

    protected function tearDown(): void {
        nosql::$runner = null;
        parent::tearDown();
    }

    /**
     * The last statement of documents is compared with the reference, in any order of the documents.
     */
    public function test_document_result(): void {
        $this->resetAfterTest();
        $this->use_node();
        $cfg = [
            'gradingmode' => 'nosql_result',
            'referencesql' => "db.ucenici.find({'kontakt.grad': 'Beograd'}, {ime: 1, _id: 0})",
            'gradingconfig' => '{"model": "document", "dataset": "skola_doc", "ignoreRowOrder": true}',
        ];
        $good = verifier::grade($cfg, "db.ucenici.find({'kontakt.grad': 'Beograd'}, {_id: 0, ime: 1}).sort({ime: -1})");
        $this->assertTrue($good['passed'], $good['message']);
        $wrong = verifier::grade($cfg, "db.ucenici.find({'kontakt.grad': 'Nis'}, {ime: 1, _id: 0})");
        $this->assertFalse($wrong['passed']);
        $this->assertSame('wrong_result', $wrong['message']);
        $broken = verifier::grade($cfg, 'db.ucenici.nema()');
        $this->assertSame(0.0, $broken['fraction']);
        $this->assertStringContainsString('not a function', $broken['message']);
    }

    /**
     * The state: hidden checks run after the script, each is an item of the mark.
     */
    public function test_document_state_with_hidden_checks(): void {
        $this->resetAfterTest();
        $this->use_node();
        $cfg = [
            'gradingmode' => 'nosql_state',
            'referencesql' => "db.porudzbine.deleteMany({status: 'otkazano'})",
            'gradingconfig' => '{"model": "document", "dataset": "prodavnica_doc", '
                . '"calls": ["db.porudzbine.countDocuments()"], "hiddenCalls": ["db.porudzbine.find({status: \'otkazano\'})"]}',
        ];
        $this->assertTrue(verifier::grade($cfg, "db.porudzbine.deleteMany({status: 'otkazano'})")['passed']);
        $nothing = verifier::grade($cfg, 'db.porudzbine.countDocuments()');
        $this->assertSame('nosql_passed:0/2', $nothing['message']);
        // Everything deleted: the count differs, the hidden check (no cancelled orders) still matches.
        $half = verifier::grade($cfg, 'db.porudzbine.deleteMany({})');
        $this->assertSame(0.5, $half['fraction']);
    }

    /**
     * Key-value and graph answers run on their own bundles.
     */
    public function test_kv_and_graph(): void {
        $this->resetAfterTest();
        $this->use_node();
        $kv = ['gradingmode' => 'nosql_result', 'customschemasql' => "SET a 1\nSET b 2", 'referencesql' => 'GET b',
            'gradingconfig' => '{"model": "kv"}'];
        $this->assertTrue(verifier::grade($kv, 'GET b')['passed']);
        $this->assertFalse(verifier::grade($kv, 'GET a')['passed']);
        $graph = ['gradingmode' => 'nosql_result', 'customschemasql' => "CREATE (:A {n: 1}), (:A {n: 2})",
            'referencesql' => 'MATCH (x:A) RETURN x.n AS n', 'gradingconfig' => '{"model": "graph", "ignoreRowOrder": true}'];
        $this->assertTrue(verifier::grade($graph, 'MATCH (x:A) RETURN x.n AS n ORDER BY n DESC')['passed']);
        $this->assertFalse(verifier::grade($graph, 'MATCH (x:A) WHERE x.n = 1 RETURN x.n AS n')['passed']);
    }

    /**
     * The state mode needs checks, an unknown model is refused and the marker is random.
     */
    public function test_options_and_marker(): void {
        $this->resetAfterTest();
        $programs = [];
        nosql::$runner = function (string $code) use (&$programs): array {
            $programs[] = $code;
            return ['status' => 'ok', 'stdout' => '', 'stderr' => ''];
        };
        $this->assertSame('missing_calls', verifier::grade(['gradingmode' => 'nosql_state',
            'gradingconfig' => '{"model": "kv"}'], 'x')['message']);
        $this->assertSame('invalid_model', verifier::grade(['gradingmode' => 'nosql_result',
            'gradingconfig' => '{"model": "sql"}'], 'x')['message']);
        $cfg = ['gradingmode' => 'nosql_result', 'referencesql' => 'GET a', 'gradingconfig' => '{"model": "kv"}'];
        verifier::grade($cfg, 'y');
        verifier::grade($cfg, 'y');
        $this->assertCount(2, $programs);
        preg_match('/@@dblab-[0-9a-f]{16}:/', $programs[0], $a);
        preg_match('/@@dblab-[0-9a-f]{16}:/', $programs[1], $b);
        $this->assertNotSame($a[0], $b[0]);
    }
}
