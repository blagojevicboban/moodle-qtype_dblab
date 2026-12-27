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
 * Test questions of DBLab, also for the question generator (Behat).
 *
 * @package    qtype_dblab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Test questions of DBLab, also for the question generator (Behat).
 *
 * @package    qtype_dblab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_dblab_test_helper extends question_test_helper {
    /**
     * The names of the test questions.
     *
     * @return string[]
     */
    public function get_test_questions(): array {
        return ['select', 'normalization'];
    }

    /**
     * The form data which all test questions share.
     *
     * @param string $name
     * @param string $text
     * @param array $options Fields of the question type
     * @return stdClass
     */
    private static function form_data(string $name, string $text, array $options): stdClass {
        return (object) ($options + [
            'name' => $name,
            'questiontext' => ['text' => $text, 'format' => FORMAT_HTML],
            'generalfeedback' => ['text' => '', 'format' => FORMAT_HTML],
            'defaultmark' => 1.0,
            'penalty' => 0.3333333,
            'status' => \core_question\local\bank\question_version_status::QUESTION_STATUS_READY,
            'dataset' => 'school',
            'customschemasql' => '',
            'startersql' => '',
            'referencesql' => '',
            'hiddenseedsql' => '',
            'gradingconfig' => '{}',
        ]);
    }

    /**
     * A query graded with SQLite on the server.
     *
     * @return stdClass
     */
    public function get_dblab_question_form_data_select(): stdClass {
        return self::form_data('dblab-select', '<p>Show the first names of the students of class 1.</p>', [
            'gradingmode' => 'select_result',
            'referencesql' => 'SELECT first_name FROM students WHERE class_id = 1',
        ]);
    }

    /**
     * Keys and the normal form of a relation, graded in PHP alone.
     *
     * @return stdClass
     */
    public function get_dblab_question_form_data_normalization(): stdClass {
        return self::form_data('dblab-normalization', '<p>Find the keys and the normal form.</p>', [
            'gradingmode' => 'normalization',
            'gradingconfig' => '{"relation": "R(A, B, C)", "fds": "A -> B; B -> C", "ask": ["keys", "nf"]}',
        ]);
    }
}
