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

namespace qtype_dblab;

use qtype_dblab\local\sqlite_job;
use qtype_dblab\local\sqlite_process;
use qtype_dblab\local\verifier;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/question/engine/tests/helpers.php');

/**
 * Tests of the process which runs SQLite, and of what a student gets when it cannot run.
 *
 * @package    qtype_dblab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_dblab\local\sqlite_process
 * @covers     \qtype_dblab\local\sqlite_job
 * @covers     \qtype_dblab_question
 */
final class sqlite_process_test extends \qbehaviour_walkthrough_test_base {
    /**
     * Skips a test which needs SQLite.
     */
    private function need_sqlite(): void {
        $env = verifier::check_environment();
        if (!$env['available']) {
            $this->markTestSkipped('SQLite verifier environment unavailable: ' . $env['reason']);
        }
    }

    /**
     * One of the questions of the test helper, saved and loaded.
     *
     * @param string $which
     * @return \question_definition
     */
    private function question(string $which): \question_definition {
        $this->setAdminUser();
        $generator = $this->getDataGenerator()->get_plugin_generator('core_question');
        $category = $generator->create_question_category();
        $question = $generator->create_question('dblab', $which, ['category' => $category->id]);
        return \question_bank::load_question($question->id);
    }

    /**
     * Under PHP-FPM and Apache the program is the PHP command line, never PHP_BINARY itself.
     */
    public function test_php_binary(): void {
        global $CFG;
        $this->resetAfterTest();
        unset($CFG->pathtophp);
        $this->assertSame('/opt/php', sqlite_process::php_binary('cli', '/opt/php'));
        foreach ([['fpm-fcgi', '/usr/sbin/php-fpm8.3'], ['apache2handler', '']] as [$sapi, $binary]) {
            $path = sqlite_process::php_binary($sapi, $binary, dirname(PHP_BINARY));
            $this->assertStringNotContainsString('fpm', $path);
            $this->assertSame('cli', trim((string) shell_exec(escapeshellarg($path) . ' -r "echo PHP_SAPI;"')));
        }
        // Nothing in the folder: the name alone is found through PATH.
        $this->assertSame('php', sqlite_process::php_binary('fpm-fcgi', '/nowhere/php-fpm', '/nowhere'));
        $CFG->pathtophp = PHP_BINARY;
        $this->assertSame(PHP_BINARY, sqlite_process::php_binary('fpm-fcgi', '/usr/sbin/php-fpm8.3'));
        $CFG->pathtophp = '/nowhere/php';
        $this->assertSame('/opt/php', sqlite_process::php_binary('cli', '/opt/php'));
    }

    /**
     * What the worker did not answer is a failure of the server; an error of SQL or of memory is not.
     */
    public function test_decode(): void {
        $this->assertSame(['ok' => true], sqlite_process::decode('{"ok":true}', ''));
        $this->assertArrayNotHasKey('unavailable', sqlite_process::decode('{"ok":false,"error":"no such table: x"}', ''));
        $this->assertTrue(sqlite_process::decode('Usage: php-fpm8.3 [-n] [-e]', '')['unavailable']);
        $this->assertTrue(sqlite_process::decode('', '')['unavailable']);
        $memory = sqlite_process::decode('', 'PHP Fatal error:  Allowed memory size of 67108864 bytes exhausted');
        $this->assertArrayNotHasKey('unavailable', $memory);
        $this->assertFalse($memory['ok']);
    }

    /**
     * The job gives the same in this process and in the child process.
     */
    public function test_job_in_both_processes(): void {
        $this->need_sqlite();
        $jobs = [
            ['seedSql' => 'CREATE TABLE t (a INTEGER PRIMARY KEY); INSERT INTO t VALUES (1), (2);', 'sql' => 'SELECT a FROM t',
                'verifyQueries' => ['SELECT COUNT(*) AS n FROM t'], 'introspect' => true],
            ['sql' => 'SELECT * FROM missing'],
            ['dbTests' => ['variants' => ['CREATE TABLE t (a INTEGER)'], 'tests' => [
                ['action' => 'INSERT INTO t VALUES (1)', 'expectError' => false, 'check' => 'SELECT a FROM t', 'rows' => [[1]]],
            ]]],
        ];
        foreach ($jobs as $job) {
            $this->assertEquals(json_decode(json_encode(sqlite_job::run($job)), true), sqlite_process::run($job));
        }
        $this->assertSame([[1], [2]], sqlite_job::run($jobs[0])['result']['rows']);
        $this->assertFalse(sqlite_job::run($jobs[1])['ok']);
        $this->assertTrue(sqlite_job::run($jobs[2])['dbTests'][0][0]['passed']);
    }

    /**
     * An answer in a quiz is graded by SQLite.
     */
    public function test_attempt_select(): void {
        $this->need_sqlite();
        $this->resetAfterTest();
        $question = $this->question('select');
        foreach ([["SELECT first_name FROM students WHERE class_id = 1", 1.0], ['SELECT first_name FROM students', 0.0]] as $case) {
            $this->start_attempt_at_question($question, 'deferredfeedback', 1);
            $this->process_submission(['answer' => $case[0]]);
            $this->finish();
            $this->check_current_mark($case[1]);
        }
    }

    /**
     * The keys and the normal form of a relation are graded without SQLite, with a part of the mark for a part of the answer.
     */
    public function test_attempt_normalization(): void {
        $this->resetAfterTest();
        $question = $this->question('normalization');
        foreach ([['2NF', 1.0], ['BCNF', 0.5]] as [$form, $mark]) {
            $this->start_attempt_at_question($question, 'deferredfeedback', 1);
            $this->process_submission(['keys' => 'A', 'nf' => $form]);
            $this->finish();
            $this->check_current_mark($mark);
        }
    }

    /**
     * When the server cannot run the worker, the answer waits for the teacher and is not marked as wrong.
     */
    public function test_attempt_without_worker(): void {
        global $CFG;
        $this->need_sqlite();
        $this->resetAfterTest();
        $question = $this->question('select');
        // A program that runs and ends without an answer, as php-fpm does.
        $CFG->pathtophp = '/bin/echo';
        $this->start_attempt_at_question($question, 'deferredfeedback', 1);
        $this->process_submission(['answer' => 'SELECT first_name FROM students WHERE class_id = 1']);
        $this->finish();
        $this->assertDebuggingCalled();
        $this->check_current_state(\question_state::$needsgrading);
        $this->check_current_mark(null);

        // The teacher can grade it, and the review does not say that the answer is wrong.
        $this->displayoptions->manualcomment = \question_display_options::EDITABLE;
        $this->render();
        $this->assertDebuggingCalled();
        $this->assertStringContainsString(get_string('gradingunavailable', 'qtype_dblab'), $this->currentoutput);
        $this->assertStringNotContainsString('alert-danger', $this->currentoutput);
        $this->manual_grade('Good.', 1, FORMAT_HTML);
        $this->check_current_mark(1.0);
    }
}
