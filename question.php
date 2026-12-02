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
 * DBLab question definition class.
 *
 * @package    qtype_dblab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/question/type/questionbase.php');

/**
 * Represents a DBLab SQLite question graded by the isolated server-side verifier.
 *
 * @package    qtype_dblab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_dblab_question extends question_graded_automatically {
    /** @var string Dataset identifier. */
    public string $dataset = 'skola';

    /** @var string Custom schema SQL. */
    public string $customschemasql = '';

    /** @var string Starter SQL shown to students. */
    public string $startersql = '';

    /** @var string Grading mode (select_result, dml_state, ddl_schema, sql_constraints). */
    public string $gradingmode = 'select_result';

    /** @var string Reference SQL (server-only). */
    public string $referencesql = '';

    /** @var string Hidden seed SQL for anti-hardcode check (server-only). */
    public string $hiddenseedsql = '';

    /** @var string JSON grading configuration (server-only). */
    public string $gradingconfig = '{}';

    /**
     * Expected form data fields.
     *
     * @return array
     */
    public function get_expected_data(): array {
        return ['answer' => PARAM_RAW];
    }

    /**
     * Summarise a student response for reports.
     *
     * @param array $response
     * @return string|null
     */
    public function summarise_response(array $response): ?string {
        return isset($response['answer']) ? trim((string) $response['answer']) : null;
    }

    /**
     * Whether the response is complete enough to grade.
     *
     * @param array $response
     * @return bool
     */
    public function is_complete_response(array $response): bool {
        return !empty(trim((string) ($response['answer'] ?? '')));
    }

    /**
     * Validation error message when response is incomplete.
     *
     * @param array $response
     * @return string
     */
    public function get_validation_error(array $response): string {
        return $this->is_complete_response($response) ? '' : get_string('pleaseenterananswer', 'qtype_dblab');
    }

    /**
     * Compare two responses for equality.
     *
     * @param array $prevresponse
     * @param array $newresponse
     * @return bool
     */
    public function is_same_response(array $prevresponse, array $newresponse): bool {
        return question_utils::arrays_same_at_key_missing_is_blank($prevresponse, $newresponse, 'answer');
    }

    /**
     * Return a correct response sample (only shown when quiz review rules allow rightanswer).
     *
     * @return array
     */
    public function get_correct_response(): array {
        return ['answer' => $this->referencesql];
    }

    /**
     * Grade a student SQL response on the server via the isolated SQLite verifier.
     *
     * @param array $response
     * @return array{0: float, 1: question_state}
     */
    public function grade_response(array $response): array {
        $sql = trim((string) ($response['answer'] ?? ''));
        if ($sql === '') {
            return [0.0, question_state::$gradedwrong];
        }
        $res = \qtype_dblab\local\verifier::grade([
            'dataset' => $this->dataset,
            'customschemasql' => $this->customschemasql,
            'gradingmode' => $this->gradingmode,
            'referencesql' => $this->referencesql,
            'hiddenseedsql' => $this->hiddenseedsql,
            'gradingconfig' => $this->gradingconfig,
        ], $sql);
        $fraction = (float) ($res['fraction'] ?? 0.0);
        return [$fraction, question_state::graded_state_for_fraction($fraction)];
    }
}
