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
 * Backup and restore PHPUnit test for qtype_dblab.
 *
 * @package    qtype_dblab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_dblab;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/backup/util/includes/backup_includes.php');
require_once($CFG->dirroot . '/backup/util/includes/restore_includes.php');

/**
 * Verifies that all qtype_dblab_options fields (including hidden seeds) survive Moodle course backup & restore.
 *
 * @package    qtype_dblab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \backup_qtype_dblab_plugin
 * @covers     \restore_qtype_dblab_plugin
 */
final class backup_restore_test extends \advanced_testcase {
    /**
     * Back up and restore a course containing a quiz with a qtype_dblab question.
     */
    public function test_backup_and_restore_preserves_options(): void {
        global $DB, $USER;

        $this->resetAfterTest(true);
        $this->setAdminUser();

        $gen = $this->getDataGenerator();
        $course = $gen->create_course();
        $quiz = $gen->create_module('quiz', ['course' => $course->id]);
        $context = \context_module::instance($quiz->cmid);
        $qgen = $gen->get_plugin_generator('core_question');
        $cat = $qgen->create_question_category(['contextid' => $context->id]);

        $qtype = \question_bank::get_qtype('dblab');
        $q = new \stdClass();
        $q->category = $cat->id;
        $q->qtype = 'dblab';
        $q->createdby = $USER->id;

        $form = new \stdClass();
        $form->category = $cat->id . ',' . $context->id;
        $form->name = 'DBLab backup test';
        $form->questiontext = ['text' => '<p>Query ucenici</p>', 'format' => FORMAT_HTML];
        $form->defaultmark = 1;
        $form->penalty = 0.3333333;
        $form->generalfeedback = ['text' => '', 'format' => FORMAT_HTML];
        $form->status = \core_question\local\bank\question_version_status::QUESTION_STATUS_READY;
        $form->context = $context;
        $form->dataset = 'prodavnica';
        $form->customschemasql = 'CREATE TABLE demo (id INTEGER PRIMARY KEY);';
        $form->startersql = 'SELECT * FROM demo;';
        $form->gradingmode = 'select_result';
        $form->referencesql = 'SELECT id FROM demo ORDER BY id;';
        $form->hiddenseedsql = 'INSERT INTO demo VALUES (42);';
        $form->gradingconfig = '{"strictRowOrder":true,"requiredClauses":["ORDER BY"]}';

        $saved = $qtype->save_question($q, $form);
        quiz_add_quiz_question($saved->id, $quiz);

        $bc = new \backup_controller(
            \backup::TYPE_1COURSE,
            $course->id,
            \backup::FORMAT_MOODLE,
            \backup::INTERACTIVE_NO,
            \backup::MODE_GENERAL,
            $USER->id
        );
        $backupid = $bc->get_backupid();
        $bc->execute_plan();
        $results = $bc->get_results();
        $file = $results['backup_destination'];
        $bc->destroy();

        $fp = get_file_packer('application/vnd.moodle.backup');
        $backupdir = make_backup_temp_directory($backupid);
        $file->extract_to_pathname($fp, $backupdir);

        $newcourseid = \restore_dbops::create_new_course('Restored', 'RESTORED', $course->category);
        $rc = new \restore_controller(
            $backupid,
            $newcourseid,
            \backup::INTERACTIVE_NO,
            \backup::MODE_GENERAL,
            $USER->id,
            \backup::TARGET_NEW_COURSE
        );
        $this->assertTrue($rc->execute_precheck());
        $rc->execute_plan();
        $rc->destroy();

        $records = array_values($DB->get_records('qtype_dblab_options', [], 'id ASC'));
        $this->assertCount(2, $records);
        $restored = $records[1];
        $this->assertSame('prodavnica', $restored->dataset);
        $this->assertSame($form->customschemasql, $restored->customschemasql);
        $this->assertSame($form->referencesql, $restored->referencesql);
        $this->assertSame($form->hiddenseedsql, $restored->hiddenseedsql);
        $this->assertSame($form->gradingconfig, $restored->gradingconfig);
    }
}
