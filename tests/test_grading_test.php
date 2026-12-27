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
 * Tests of the service behind the "Test grading" button.
 *
 * @package    qtype_dblab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_dblab;

use qtype_dblab\external\test_grading;

/**
 * Tests of the service behind the "Test grading" button.
 *
 * @package    qtype_dblab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_dblab\external\test_grading
 */
final class test_grading_test extends \advanced_testcase {
    /**
     * A correct normalization task passes without a reference, which this mode does not have.
     */
    public function test_normalization_needs_no_reference(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $config = json_encode(['relation' => 'R(A, B, C)', 'fds' => 'A -> B; B -> C', 'ask' => ['keys', 'nf', 'decomposition']]);
        $res = test_grading::execute(\context_system::instance()->id, 'school', '', 'normalization', '', '', $config);
        $this->assertTrue($res['passed'], $res['message']);
        $this->assertSame(1.0, $res['fraction']);
        $this->assertSame(get_string('feedback_passed', 'qtype_dblab'), $res['message']);
    }

    /**
     * A mode without a solution to try says so and does not report a wrong configuration.
     */
    public function test_missing_solution(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $res = test_grading::execute(\context_system::instance()->id, 'school', '', 'ddl_schema');
        $this->assertFalse($res['passed']);
        $this->assertSame(get_string('tb_noreference', 'qtype_dblab'), $res['message']);
    }

    /**
     * Only a person who may add or edit questions can run it.
     */
    public function test_requires_capability(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $this->setUser($this->getDataGenerator()->create_and_enrol($course, 'student'));
        $this->expectException(\required_capability_exception::class);
        test_grading::execute(\context_course::instance($course->id)->id, 'school', '', 'select_result', 'SELECT 1');
    }
}
