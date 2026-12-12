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

    /** @var string Grading mode (select_result, dml_state, ddl_schema, sql_constraints, ra_result, routine_result, grants_state, nosql_result, nosql_state, db_tests, er_model, normalization). */
    public string $gradingmode = 'select_result';

    /** @var string Reference SQL (server-only). */
    public string $referencesql = '';

    /** @var string Hidden seed SQL for anti-hardcode check (server-only). */
    public string $hiddenseedsql = '';

    /** @var string JSON grading configuration (server-only). */
    public string $gradingconfig = '{}';

    /**
     * The grading options of the question.
     *
     * @return array
     */
    public function grading_options(): array {
        $opts = json_decode($this->gradingconfig, true);
        return is_array($opts) ? $opts : [];
    }

    /**
     * Names of the answer fields: one editor, or the parts of a normalisation question.
     *
     * @return string[]
     */
    public function answer_fields(): array {
        if ($this->gradingmode !== 'normalization') {
            return ['answer'];
        }
        return \qtype_dblab\local\verifier::asked_parts($this->grading_options());
    }

    /**
     * The response as the single text which the verifier grades.
     *
     * @param array $response
     * @return string Empty when nothing was answered
     */
    public function answer_text(array $response): string {
        $values = [];
        foreach ($this->answer_fields() as $field) {
            $values[$field] = trim((string) ($response[$field] ?? ''));
        }
        if (implode('', $values) === '') {
            return '';
        }
        // An editor with no entities is no answer.
        if ($this->gradingmode === 'er_model') {
            $model = json_decode($values['answer'], true);
            return \qtype_dblab\local\ermodel::is_model($model) && !empty($model['entities']) ? $values['answer'] : '';
        }
        return $this->gradingmode === 'normalization' ? json_encode($values) : $values['answer'];
    }

    /**
     * Expected form data fields.
     *
     * @return array
     */
    public function get_expected_data(): array {
        return array_fill_keys($this->answer_fields(), PARAM_RAW);
    }

    /**
     * Summarise a student response for reports.
     *
     * @param array $response
     * @return string|null
     */
    public function summarise_response(array $response): ?string {
        if ($this->gradingmode !== 'normalization') {
            return isset($response['answer']) ? trim((string) $response['answer']) : null;
        }
        $lines = [];
        foreach ($this->answer_fields() as $field) {
            if (trim((string) ($response[$field] ?? '')) !== '') {
                $lines[] = $field . ': ' . trim((string) $response[$field]);
            }
        }
        return $lines ? implode(' | ', $lines) : null;
    }

    /**
     * Whether the response is complete enough to grade.
     *
     * @param array $response
     * @return bool
     */
    public function is_complete_response(array $response): bool {
        if ($this->gradingmode === 'er_model') {
            return $this->answer_text($response) !== '';
        }
        foreach ($this->answer_fields() as $field) {
            if (trim((string) ($response[$field] ?? '')) === '') {
                return false;
            }
        }
        return true;
    }

    /**
     * Whether there is something to grade: a normalisation answer may be partial.
     *
     * @param array $response
     * @return bool
     */
    public function is_gradable_response(array $response): bool {
        return $this->answer_text($response) !== '';
    }

    /**
     * Validation error message when response is incomplete.
     *
     * @param array $response
     * @return string
     */
    public function get_validation_error(array $response): string {
        if ($this->is_complete_response($response)) {
            return '';
        }
        $key = $this->gradingmode === 'normalization' ? 'pleaseanswerall' : 'pleaseenterananswer';
        return get_string($key, 'qtype_dblab');
    }

    /**
     * Compare two responses for equality.
     *
     * @param array $prevresponse
     * @param array $newresponse
     * @return bool
     */
    public function is_same_response(array $prevresponse, array $newresponse): bool {
        foreach ($this->answer_fields() as $field) {
            if (!question_utils::arrays_same_at_key_missing_is_blank($prevresponse, $newresponse, $field)) {
                return false;
            }
        }
        return true;
    }

    /**
     * Return a correct response sample (only shown when quiz review rules allow rightanswer).
     *
     * @return array
     */
    public function get_correct_response(): array {
        if ($this->gradingmode !== 'normalization') {
            return ['answer' => $this->referencesql];
        }
        $opts = $this->grading_options();
        try {
            $relation = \qtype_dblab\local\normalize::parse_relation((string) ($opts['relation'] ?? ''));
            $attributes = $relation['attributes'];
            $dependencies = \qtype_dblab\local\normalize::parse_dependencies($attributes, (string) ($opts['fds'] ?? ''));
        } catch (\InvalidArgumentException $e) {
            return [];
        }
        $all = (1 << count($attributes)) - 1;
        $set = fn($mask) => \qtype_dblab\local\normalize::set_text($attributes, $mask);
        $keys = \qtype_dblab\local\normalize::candidate_keys($all, $dependencies);
        $parts = \qtype_dblab\local\normalize::decompose($all, $dependencies);
        $correct = [
            'keys' => implode('; ', array_map(fn($key) => '{' . $set($key) . '}', $keys)),
            'nf' => \qtype_dblab\local\normalize::normal_form($all, $dependencies),
            'decomposition' => implode('; ', array_map(
                fn($part, $i) => 'R' . ($i + 1) . '(' . $set($part) . ')',
                $parts,
                array_keys($parts)
            )),
        ];
        return array_intersect_key($correct, array_flip($this->answer_fields()));
    }

    /**
     * Grade a response on the server.
     *
     * @param array $response
     * @return array{0: float, 1: question_state}
     */
    public function grade_response(array $response): array {
        $sql = $this->answer_text($response);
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
