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
        if ($question->gradingmode === 'normalization') {
            return $this->normalization_controls($qa, $options);
        }
        $algebra = $question->gradingmode === 'ra_result';
        // Functions and procedures of MariaDB run on the CodeLab runner, in the editor of filter_dblab for that engine.
        $mysql = in_array($question->gradingmode, ['routine_result', 'grants_state'], true);
        // The answer of a conceptual model is the er-v1 JSON of the editor, graded in PHP.
        $er = $question->gradingmode === 'er_model';
        // NoSQL answers: the model and the dataset are public, the rest of the grading options are not.
        $nosql = in_array($question->gradingmode, ['nosql_result', 'nosql_state'], true);
        $nosqlcfg = $nosql ? (json_decode((string) $question->gradingconfig, true) ?: []) : [];
        $inputname = $qa->get_qt_field_name('answer');
        $inputid = $inputname . '_input';
        $hostid = $inputname . '_sandbox';
        $current = $qa->get_last_qt_var('answer', $question->startersql);

        // Public config only: never send referencesql, hiddenseedsql or gradingconfig to the browser.
        $publiccfg = [
            'schema' => 'dblab-v1',
            'dataset' => $nosql ? (string) ($nosqlcfg['dataset'] ?? '') : ($question->dataset ?: 'skola'),
            'customSchemaSql' => $question->customschemasql,
            'datalang' => \qtype_dblab\local\datasets::site_lang(),
            'starterSql' => $current,
            'language' => $algebra ? 'ra' : 'sql',
            'engine' => $mysql ? 'mysql' : ($er ? 'er' : ($nosql ? 'nosql' : 'sqlite')),
            'model' => (string) ($nosqlcfg['model'] ?? 'document'),
            'mode' => $options->readonly ? 'readonly' : 'sandbox',
            'ui' => [
                'showSchemaTree' => true,
                'showErDiagram' => true,
                'allowStepper' => false,
                'allowPlan' => true,
                // The editor is the answer, in the language of the question. This also keeps SQL out of algebra questions.
                'allowLanguages' => false,
                // The answer is the SQL of one script, so other sessions and restored files would mislead.
                'allowSessions' => false,
                'allowBackup' => false,
                // GRANT and REVOKE of the answer are read, not run: the student has nothing to run in the editor.
                'allowRun' => $question->gradingmode !== 'grants_state',
                'maxRows' => 200,
            ],
        ];

        $this->page->requires->js_call_amd('qtype_dblab/attempt', 'init', [[
            'hostId' => $hostid,
            'contextid' => $this->page->context->id,
            'inputId' => $inputid,
            'config' => $publiccfg,
            'sqljsBase' => $CFG->wwwroot . '/filter/dblab/thirdparty/sqljs',
        ]]);

        $out = html_writer::tag('div', $question->format_questiontext($qa), ['class' => 'qtext']);
        if ($er) {
            $env = ['available' => true];
        } else if ($nosql) {
            $env = ['available' => \qtype_dblab\local\nosql::runner_available()];
        } else if ($mysql) {
            $grants = $question->gradingmode === 'grants_state';
            $env = ['available' => $grants ? \qtype_dblab\local\verifier::steps_available()
                : \qtype_dblab\local\verifier::runner_available()];
        } else {
            $env = \qtype_dblab\local\verifier::check_environment();
        }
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
     * The relation, its dependencies and one field for every part of a normalisation question.
     *
     * @param question_attempt $qa
     * @param question_display_options $options
     * @return string
     */
    private function normalization_controls(question_attempt $qa, question_display_options $options): string {
        $question = $qa->get_question();
        $opts = $question->grading_options();
        // Only the problem itself is shown, never the other grading options.
        $problem = (string) ($opts['relation'] ?? '') . "\n"
            . implode("\n", array_filter(array_map('trim', preg_split('/[;\n]/', (string) ($opts['fds'] ?? '')))));
        $out = html_writer::tag('div', $question->format_questiontext($qa), ['class' => 'qtext']);
        $out .= html_writer::tag('pre', s($problem), ['class' => 'qtype_dblab-problem p-2 border rounded bg-light']);
        foreach ($question->answer_fields() as $field) {
            $name = $qa->get_qt_field_name($field);
            $value = (string) $qa->get_last_qt_var($field, '');
            $label = html_writer::label(get_string('answer_' . $field, 'qtype_dblab'), $name, true, ['class' => 'fw-semibold']);
            $attrs = ['id' => $name, 'name' => $name, 'class' => 'form-control font-monospace'];
            if ($field === 'nf') {
                $forms = ['1NF' => '1NF', '2NF' => '2NF', '3NF' => '3NF', 'BCNF' => 'BCNF'];
                if ($options->readonly) {
                    $attrs['disabled'] = 'disabled';
                }
                $attrs['class'] = 'form-select w-auto';
                $input = html_writer::select($forms, $name, $value, ['' => 'choosedots'], $attrs);
            } else {
                if ($options->readonly) {
                    $attrs['readonly'] = 'readonly';
                }
                $input = html_writer::empty_tag('input', $attrs + ['type' => 'text', 'value' => $value]);
            }
            $out .= html_writer::div($label . $input, 'mb-2');
        }
        return $out;
    }

    /**
     * Render server-verified feedback and a color-coded row diff table during quiz review.
     *
     * @param question_attempt $qa
     * @return string
     */
    public function specific_feedback(question_attempt $qa): string {
        $question = $qa->get_question();
        $sql = $question->answer_text($qa->get_last_qt_data());
        if ($sql === '') {
            return '';
        }
        $res = \qtype_dblab\local\verifier::grade([
            'dataset' => $question->dataset,
            'customschemasql' => $question->customschemasql,
            'gradingmode' => $question->gradingmode,
            'referencesql' => $question->referencesql,
            'hiddenseedsql' => $question->hiddenseedsql,
            'gradingconfig' => $question->gradingconfig,
        ], $sql);

        if (!empty($res['passed'])) {
            return html_writer::div(get_string('feedback_passed', 'qtype_dblab'), 'alert alert-success py-1 px-2 small mt-2');
        }

        if (\qtype_dblab\local\verifier::is_ungraded($res)) {
            return html_writer::div(get_string('gradingunavailable', 'qtype_dblab'), 'alert alert-warning py-1 px-2 small mt-2');
        }

        $msg = (string) ($res['message'] ?? '');
        $nosql = in_array($question->gradingmode, ['nosql_result', 'nosql_state'], true);
        if ($nosql && $msg === 'wrong_result') {
            $text = get_string('feedback_nosql_wrong', 'qtype_dblab');
        } else if ($nosql && preg_match('~^nosql_passed:(\d+)/(\d+)$~', $msg, $m)) {
            $text = get_string('feedback_nosql_partial', 'qtype_dblab', ['passed' => $m[1], 'total' => $m[2]]);
        } else {
            $text = get_string('feedback_failed', 'qtype_dblab', s($msg));
        }
        $out = html_writer::div($text, 'alert alert-danger py-1 px-2 small mt-2');

        foreach (($res['details']['parts'] ?? []) as $part => $correct) {
            $badge = html_writer::span($correct ? '&#10003;' : '&#10007;', $correct ? 'text-success' : 'text-danger');
            $out .= html_writer::div($badge . ' ' . get_string('answer_' . $part, 'qtype_dblab'), 'small');
        }

        if (!empty($res['details']['expected']) && !empty($res['details']['actual'])) {
            $out .= self::render_diff_table($res['details']['expected'], $res['details']['actual']);
        }
        return $out;
    }

    /**
     * Render an HTML diff table comparing expected and actual SQLite result rows.
     *
     * @param array $expected {columns: string[], rows: array[]}
     * @param array $actual {columns: string[], rows: array[]}
     * @return string
     */
    private static function render_diff_table(array $expected, array $actual): string {
        $cols = $expected['columns'] ?? [];
        $headcells = html_writer::tag('th', get_string('diffstatus', 'filter_dblab'));
        foreach ($cols as $c) {
            $headcells .= html_writer::tag('th', s($c));
        }
        $thead = html_writer::tag('thead', html_writer::tag('tr', $headcells));

        $keyof = function (array $row): string {
            return json_encode(array_map(fn($v) => $v === null ? null : trim((string) $v), $row));
        };
        $expmap = [];
        foreach (($expected['rows'] ?? []) as $r) {
            $k = $keyof($r);
            $expmap[$k] = ($expmap[$k] ?? 0) + 1;
        }

        $rowshtml = '';
        $makerow = function (string $badge, string $cls, array $row): string {
            $cells = html_writer::tag('td', $badge, ['class' => 'fw-bold text-center']);
            foreach ($row as $cell) {
                $cells .= html_writer::tag('td', $cell === null ? 'NULL' : s((string) $cell));
            }
            return html_writer::tag('tr', $cells, ['class' => $cls]);
        };

        foreach (($actual['rows'] ?? []) as $r) {
            $k = $keyof($r);
            if (($expmap[$k] ?? 0) > 0) {
                $expmap[$k]--;
                $rowshtml .= $makerow('=', 'table-success', $r);
            } else {
                $rowshtml .= $makerow('+', 'table-warning', $r);
            }
        }
        foreach (($expected['rows'] ?? []) as $r) {
            $k = $keyof($r);
            if (($expmap[$k] ?? 0) > 0) {
                $expmap[$k]--;
                $rowshtml .= $makerow('-', 'table-danger', $r);
            }
        }

        $table = html_writer::tag(
            'table',
            $thead . html_writer::tag('tbody', $rowshtml),
            ['class' => 'table table-sm table-bordered small mb-0']
        );
        return html_writer::div($table, 'table-responsive mt-2');
    }

    /**
     * Render the correct response when allowed by quiz review options.
     *
     * @param question_attempt $qa
     * @return string
     */
    public function correct_response(question_attempt $qa): string {
        $question = $qa->get_question();
        if ($question->gradingmode === 'normalization') {
            $lines = [];
            foreach ($question->get_correct_response() as $field => $value) {
                $lines[] = get_string('answer_' . $field, 'qtype_dblab') . ': ' . $value;
            }
            return html_writer::tag('pre', s(implode("\n", $lines)), ['class' => 'rightanswer p-2 border rounded bg-light']);
        }
        if (trim($question->referencesql) === '') {
            return '';
        }
        return html_writer::tag(
            'div',
            get_string('correctansweris', 'qtype_dblab')
            . html_writer::tag('pre', s($question->referencesql), ['class' => 'mt-1 p-2 border rounded bg-light']),
            ['class' => 'rightanswer']
        );
    }
}
