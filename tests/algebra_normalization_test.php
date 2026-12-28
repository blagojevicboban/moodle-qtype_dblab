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
 * PHPUnit tests for relational algebra and normalisation questions.
 *
 * @package    qtype_dblab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_dblab;

use qtype_dblab\local\normalize;
use qtype_dblab\local\relalg;
use qtype_dblab\local\relalg_exception;
use qtype_dblab\local\verifier;

/**
 * Tests for the modes ra_result and normalization.
 *
 * @package    qtype_dblab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_dblab\local\relalg
 * @covers     \qtype_dblab\local\normalize
 * @covers     \qtype_dblab\local\verifier
 */
final class algebra_normalization_test extends \advanced_testcase {
    /**
     * Skip execution tests cleanly when pdo_sqlite is not installed on the host.
     */
    private function require_sqlite(): void {
        $env = verifier::check_environment();
        if (!$env['available']) {
            $this->markTestSkipped('SQLite verifier environment unavailable: ' . $env['reason']);
        }
    }

    /**
     * An expression is graded by its result, against an expression or an SQL reference.
     */
    public function test_algebra_result(): void {
        $this->require_sqlite();
        $cfg = [
            'dataset' => 'skola',
            'gradingmode' => 'ra_result',
            'referencesql' => 'π[ime, prezime](σ[prosek > 4.5](ucenici))',
            'hiddenseedsql' => "INSERT INTO ucenici (id, ime, prezime, godiste, prosek, odeljenje_id) "
                . "VALUES (99, 'Test', 'X', 2009, 4.99, 1);",
        ];
        $good = verifier::grade($cfg, "-- Mine.\nproject[ime, prezime](select[prosek >= 4.51](ucenici))");
        $this->assertTrue($good['passed'], $good['message']);
        $cfg['referencesql'] = "-- As SQL.\nSELECT ime, prezime FROM ucenici WHERE prosek > 4.5; -- end";
        $this->assertTrue(verifier::grade($cfg, 'π[ime, prezime](σ[¬(prosek ≤ 4.5)](ucenici))')['passed']);
        $this->assertFalse(verifier::grade($cfg, 'π[ime, prezime](ucenici)')['passed']);
        $sql = verifier::grade($cfg, 'SELECT ime, prezime FROM ucenici WHERE prosek > 4.5');
        $this->assertStringStartsWith('ra_error:', $sql['message']);
    }

    /**
     * Joins, set operators and division translate to queries SQLite accepts.
     */
    public function test_algebra_operators(): void {
        $this->require_sqlite();
        $seed = "CREATE TABLE r (a INTEGER, b TEXT); CREATE TABLE s (b TEXT); "
            . "INSERT INTO r VALUES (1, 'x'), (1, 'y'), (2, 'x'), (3, 'y'); INSERT INTO s VALUES ('x'), ('y');";
        $cases = [
            'r ÷ s' => 'SELECT 1',
            'r ⋈ s' => 'SELECT a, b FROM r',
            'π[b](r) − s ∪ π[b](s ⋈ r)' => 'SELECT b FROM s',
            'r ⋈[x.a < r.a] ρ[x](r)' => 'SELECT r.a, r.b, x.a, x.b FROM r, r AS x WHERE x.a < r.a',
            'π[a](r) ∩ ρ[a -> n](π[a](σ[a IN (1, 2)](r)))' => 'SELECT DISTINCT a FROM r WHERE a < 3',
        ];
        foreach ($cases as $expression => $reference) {
            $cfg = ['customschemasql' => $seed, 'gradingmode' => 'ra_result', 'referencesql' => $reference];
            $result = verifier::grade($cfg, $expression);
            $this->assertTrue($result['passed'], $expression . ': ' . $result['message']);
        }
    }

    /**
     * A condition cannot carry anything but comparisons.
     */
    public function test_algebra_refuses_other_sql(): void {
        $schema = ['r' => ['name' => 'r', 'columns' => ['a']]];
        $cases = [
            'σ[1) OR (1](r)' => 'condition',
            'σ[a = 1; DROP TABLE r](r)' => 'condition',
            'σ[abs(a) = 1](r)' => 'condition',
            'σ[a IN (SELECT a FROM r)](r)' => 'unknownattr',
            'π[a](secret)' => 'unknownrel',
            'r × r' => 'duplicate',
            'r; DELETE FROM r' => 'syntax',
        ];
        foreach ($cases as $expression => $code) {
            try {
                relalg::to_sql($expression, $schema);
                $this->fail($expression);
            } catch (relalg_exception $e) {
                $this->assertSame($code, $e->errorcode, $expression);
            }
        }
    }

    /**
     * Keys, normal form and decomposition are graded separately.
     */
    public function test_normalization(): void {
        $cfg = [
            'gradingmode' => 'normalization',
            'gradingconfig' => json_encode(['relation' => 'R(A, B, C, D)', 'fds' => 'A -> B; B -> C']),
        ];
        $answer = ['keys' => '{D, A}', 'nf' => '1nf', 'decomposition' => 'R1(A, B); R2(B, C); R3(A, D)'];
        $good = verifier::grade($cfg, json_encode($answer));
        $this->assertTrue($good['passed'], $good['message']);
        // Splitting B -> C apart loses it; the whole relation is not in 3NF.
        foreach (['R1(A, B); R2(A, C); R3(A, D)', 'R(A, B, C, D)', 'R1(A, B); R2(B, C)'] as $wrong) {
            $result = verifier::grade($cfg, json_encode(['decomposition' => $wrong] + $answer));
            $this->assertSame('normalization_passed:2/3', $result['message'], $wrong);
        }
        $this->assertSame(0.0, verifier::grade($cfg, json_encode(['keys' => 'A; D', 'nf' => '2NF']))['fraction']);
        // Text which cannot be read is a wrong answer, not an error.
        $unread = verifier::grade($cfg, json_encode(['keys' => 'Z', 'nf' => '1NF', 'decomposition' => 'R1 A B']));
        $this->assertSame('normalization_passed:1/3', $unread['message']);
        $cfg['gradingconfig'] = '{}';
        $this->assertSame('reference_error', verifier::grade($cfg, json_encode($answer))['message']);
    }

    /**
     * Normal forms and the suggested decomposition.
     */
    public function test_normal_forms(): void {
        $cases = [
            ['R(A,B,C)', 'A->BC', 'BCNF'],
            ['R(A,B,C)', 'AB->C; C->B', '3NF'],
            ['R(A,B,C)', 'A->B; B->C', '2NF'],
            ['R(A,B,C,D)', 'A->B; B->C', '1NF'],
            ['R(A,B,C,D,E)', 'A->B; C->D', '1NF'],
        ];
        foreach ($cases as [$relation, $fds, $form]) {
            $attributes = normalize::parse_relation($relation)['attributes'];
            $dependencies = normalize::parse_dependencies($attributes, $fds);
            $all = (1 << count($attributes)) - 1;
            $this->assertSame($form, normalize::normal_form($all, $dependencies), $fds);
            $parts = normalize::decompose($all, $dependencies);
            $this->assertTrue(normalize::is_good_decomposition(count($attributes), $parts, $dependencies), $fds);
        }
    }

    /**
     * A normalisation question has one field per asked part and grades a partial answer.
     */
    public function test_normalization_question(): void {
        global $CFG;
        require_once($CFG->dirroot . '/question/engine/lib.php');
        require_once($CFG->dirroot . '/question/type/dblab/question.php');
        $question = new \qtype_dblab_question();
        $question->gradingmode = 'normalization';
        $question->gradingconfig = json_encode(['relation' => 'R(A,B,C)', 'fds' => 'A->B; B->C', 'ask' => ['keys', 'nf']]);
        $this->assertSame(['keys', 'nf'], array_keys($question->get_expected_data()));
        $this->assertSame(['keys' => '{A}', 'nf' => '2NF'], $question->get_correct_response());
        $this->assertFalse($question->is_complete_response(['keys' => 'A']));
        $this->assertTrue($question->is_gradable_response(['keys' => 'A']));
        $this->assertSame(0.5, $question->grade_response(['keys' => 'A'])[0]);
        $this->assertSame(1.0, $question->grade_response($question->get_correct_response())[0]);
    }

    /**
     * Both question types render in a question usage, and only the problem of the grading options reaches the page.
     */
    public function test_rendering(): void {
        global $CFG, $PAGE;
        require_once($CFG->dirroot . '/question/engine/lib.php');
        require_once($CFG->dirroot . '/question/engine/tests/helpers.php');
        require_once($CFG->dirroot . '/question/type/dblab/question.php');
        $this->resetAfterTest();
        $this->setAdminUser();
        $PAGE->set_url('/');

        $render = function (string $mode, array $extra, array $response): string {
            $question = new \qtype_dblab_question();
            \test_question_maker::initialise_a_question($question);
            $question->qtype = \question_bank::get_qtype('dblab');
            $question->questiontext = 'Solve it.';
            $question->generalfeedback = '';
            $question->gradingmode = $mode;
            foreach ($extra as $name => $value) {
                $question->$name = $value;
            }
            $quba = \question_engine::make_questions_usage_by_activity('core_question_preview', \context_system::instance());
            $quba->set_preferred_behaviour('deferredfeedback');
            $slot = $quba->add_question($question, 1);
            $quba->start_question($slot);
            $quba->process_action($slot, $response);
            $quba->finish_question($slot);
            $options = new \question_display_options();
            return $quba->render_question($slot, $options);
        };

        $html = $render('normalization', [
            'gradingconfig' => '{"relation": "R(A, B, C)", "fds": "A -> B; B -> C", "secret": "hidden-value"}',
        ], ['keys' => 'A', 'nf' => '2NF', 'decomposition' => 'R(A, B, C)']);
        $this->assertStringContainsString("R(A, B, C)\nA -&gt; B\nB -&gt; C", $html);
        $this->assertStringContainsString('_keys', $html);
        $this->assertStringContainsString('_decomposition', $html);
        $this->assertStringContainsString('Checks passed: 2 of 3.', $html);
        $this->assertStringNotContainsString('normalization_passed', $html);
        $this->assertStringContainsString('R1(A, B); R2(B, C)', $html);
        $this->assertStringNotContainsString('hidden-value', $html);

        $html = $render('ra_result', ['referencesql' => 'π[ime](ucenici)'], ['answer' => 'π[prezime](ucenici)']);
        $this->assertStringContainsString('π[prezime](ucenici)', $html);
        $this->assertStringContainsString('qtype_dblab-sandbox', $html);
    }
}
