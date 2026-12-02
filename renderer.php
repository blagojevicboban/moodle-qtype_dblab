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
 * Renderer for qtype_dblab.
 *
 * @package    qtype_dblab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Generates HTML output for DBLab SQLite questions using filter_dblab sandbox (public config only).
 *
 * @package    qtype_dblab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_dblab_renderer extends qtype_renderer {
    /**
     * Render the question formulation, live DBLab sandbox and synced Moodle answer input.
     *
     * @param question_attempt $qa
     * @param question_display_options $options
     * @return string
     */
    public function formulation_and_controls(question_attempt $qa, question_display_options $options): string {
        global $CFG;

        $question = $qa->get_question();
        $inputname = $qa->get_qt_field_name('answer');
        $inputid = $inputname . '_input';
        $hostid = $inputname . '_sandbox';
        $current = $qa->get_last_qt_var('answer', $question->startersql);

        // Public config only: never send referencesql, hiddenseedsql or gradingconfig to the browser.
        $publiccfg = [
            'schema' => 'dblab-v1',
            'dataset' => $question->dataset ?: 'skola',
            'customSchemaSql' => $question->customschemasql,
            'starterSql' => $current,
            'mode' => $options->readonly ? 'readonly' : 'sandbox',
            'ui' => [
                'showSchemaTree' => true,
                'showErDiagram' => true,
                'allowStepper' => false,
                'maxRows' => 200,
            ],
        ];

        $this->page->requires->js_call_amd('qtype_dblab/attempt', 'init', [[
            'hostId' => $hostid,
            'inputId' => $inputid,
            'config' => $publiccfg,
            'sqljsBase' => $CFG->wwwroot . '/filter/dblab/thirdparty/sqljs',
        ]]);

        $out = html_writer::tag('div', $question->format_questiontext($qa), ['class' => 'qtext']);
        $env = \qtype_dblab\local\verifier::check_environment();
        if (!$env['available']) {
            $out .= html_writer::div(get_string('gradingunavailable', 'qtype_dblab'), 'alert alert-warning py-1 px-2 small');
        }
        $out .= html_writer::div('', 'qtype_dblab-sandbox', ['id' => $hostid]);

        $attrs = [
            'name' => $inputname,
            'id' => $inputid,
            'rows' => 4,
            'class' => 'form-control font-monospace d-none',
        ];
        if ($options->readonly) {
            $attrs['readonly'] = 'readonly';
        }
        $out .= html_writer::tag('textarea', s($current), $attrs);
        return $out;
    }

    /**
     * Render the correct response when allowed by quiz review options.
     *
     * @param question_attempt $qa
     * @return string
     */
    public function correct_response(question_attempt $qa): string {
        $question = $qa->get_question();
        if (trim($question->referencesql) === '') {
            return '';
        }
        return html_writer::tag('div',
            get_string('correctansweris', 'qtype_dblab')
            . html_writer::tag('pre', s($question->referencesql), ['class' => 'mt-1 p-2 border rounded bg-light']),
            ['class' => 'rightanswer']
        );
    }
}
