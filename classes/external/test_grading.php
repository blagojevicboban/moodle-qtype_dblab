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
 * External service for testing a DBLab question configuration from the editing form.
 *
 * @package    qtype_dblab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_dblab\external;

use context;
use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_single_structure;
use core_external\external_value;
use qtype_dblab\local\verifier;
use required_capability_exception;

/**
 * Runs verifier::grade() against the current editing form values so teachers can test rules before saving.
 *
 * @package    qtype_dblab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class test_grading extends external_api {
    /**
     * Parameter specification.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'contextid' => new external_value(PARAM_INT, 'Context ID of the question bank'),
            'dataset' => new external_value(PARAM_ALPHANUMEXT, 'Built-in dataset identifier'),
            'customschemasql' => new external_value(PARAM_RAW, 'Optional custom schema SQL', VALUE_DEFAULT, ''),
            'gradingmode' => new external_value(PARAM_ALPHANUMEXT, 'Grading mode'),
            'referencesql' => new external_value(PARAM_RAW, 'Reference solution', VALUE_DEFAULT, ''),
            'hiddenseedsql' => new external_value(PARAM_RAW, 'Hidden seed SQL', VALUE_DEFAULT, ''),
            'gradingconfig' => new external_value(PARAM_RAW, 'Grading options JSON', VALUE_DEFAULT, '{}'),
            'sampleanswer' => new external_value(PARAM_RAW, 'Optional sample student answer (defaults to reference)', VALUE_DEFAULT, ''),
        ]);
    }

    /**
     * Execute server-side grading check for the question form.
     *
     * @param int $contextid
     * @param string $dataset
     * @param string $customschemasql
     * @param string $gradingmode
     * @param string $referencesql
     * @param string $hiddenseedsql
     * @param string $gradingconfig
     * @param string $sampleanswer
     * @return array{passed: bool, fraction: float, message: string}
     */
    public static function execute(
        int $contextid,
        string $dataset,
        string $customschemasql = '',
        string $gradingmode = 'select_result',
        string $referencesql = '',
        string $hiddenseedsql = '',
        string $gradingconfig = '{}',
        string $sampleanswer = ''
    ): array {
        $params = self::validate_parameters(self::execute_parameters(), [
            'contextid' => $contextid,
            'dataset' => $dataset,
            'customschemasql' => $customschemasql,
            'gradingmode' => $gradingmode,
            'referencesql' => $referencesql,
            'hiddenseedsql' => $hiddenseedsql,
            'gradingconfig' => $gradingconfig,
            'sampleanswer' => $sampleanswer,
        ]);

        $context = context::instance_by_id($params['contextid']);
        self::validate_context($context);
        if (
            !has_capability('moodle/question:add', $context)
            && !has_capability('moodle/question:editmine', $context)
            && !has_capability('moodle/question:editall', $context)
        ) {
            throw new required_capability_exception($context, 'moodle/question:add', 'nopermissions', '');
        }

        $answer = trim($params['sampleanswer']) !== '' ? $params['sampleanswer'] : $params['referencesql'];
        $res = verifier::grade([
            'dataset' => $params['dataset'],
            'customschemasql' => $params['customschemasql'],
            'gradingmode' => $params['gradingmode'],
            'referencesql' => $params['referencesql'],
            'hiddenseedsql' => $params['hiddenseedsql'],
            'gradingconfig' => $params['gradingconfig'],
        ], $answer);

        return [
            'passed' => !empty($res['passed']),
            'fraction' => (float) ($res['fraction'] ?? 0.0),
            'message' => (string) ($res['message'] ?? ''),
        ];
    }

    /**
     * Return structure specification.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'passed' => new external_value(PARAM_BOOL, 'Whether the grading check passed'),
            'fraction' => new external_value(PARAM_FLOAT, 'Awarded grade fraction between 0 and 1'),
            'message' => new external_value(PARAM_TEXT, 'Verification feedback message'),
        ]);
    }
}
