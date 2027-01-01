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
 * Editing form for qtype_dblab questions.
 *
 * @package    qtype_dblab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Form definition for creating and editing DBLab questions.
 *
 * @package    qtype_dblab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_dblab_edit_form extends question_edit_form {
    /**
     * Add DBLab-specific fields to the question editing form.
     *
     * @param MoodleQuickForm $mform
     */
    protected function definition_inner($mform): void {
        global $PAGE;

        $env = \qtype_dblab\local\verifier::check_environment();
        if (!$env['available']) {
            $mform->addElement('static', 'envwarn', '', html_writer::div(
                get_string('gradingunavailable', 'qtype_dblab'),
                'alert alert-warning'
            ));
        } else {
            $phpsqlite = (new \PDO('sqlite::memory:'))->query('SELECT sqlite_version()')->fetchColumn();
            if (version_compare((string) $phpsqlite, '3.39.0', '<')) {
                $mform->addElement('static', 'verwarn', '', html_writer::div(
                    get_string('sqliteversionwarn', 'qtype_dblab', $phpsqlite),
                    'alert alert-info'
                ));
            }
        }

        $mform->addElement('select', 'dataset', get_string('dataset', 'qtype_dblab'), \qtype_dblab\local\datasets::menu());
        $mform->setDefault('dataset', \qtype_dblab\local\datasets::default_id());

        $mform->addElement(
            'textarea',
            'customschemasql',
            get_string('customschemasql', 'qtype_dblab'),
            ['rows' => 5, 'cols' => 60]
        );
        $mform->setType('customschemasql', PARAM_RAW);

        $mform->addElement('textarea', 'startersql', get_string('startersql', 'qtype_dblab'), ['rows' => 4, 'cols' => 60]);
        $mform->setType('startersql', PARAM_RAW);

        $modes = [
            'select_result' => get_string('mode_select_result', 'qtype_dblab'),
            'dml_state' => get_string('mode_dml_state', 'qtype_dblab'),
            'ddl_schema' => get_string('mode_ddl_schema', 'qtype_dblab'),
            'sql_constraints' => get_string('mode_sql_constraints', 'qtype_dblab'),
            'ra_result' => get_string('mode_ra_result', 'qtype_dblab'),
            'routine_result' => get_string('mode_routine_result', 'qtype_dblab'),
            'grants_state' => get_string('mode_grants_state', 'qtype_dblab'),
            'nosql_result' => get_string('mode_nosql_result', 'qtype_dblab'),
            'nosql_state' => get_string('mode_nosql_state', 'qtype_dblab'),
            'db_tests' => get_string('mode_db_tests', 'qtype_dblab'),
            'er_model' => get_string('mode_er_model', 'qtype_dblab'),
            'normalization' => get_string('mode_normalization', 'qtype_dblab'),
        ];
        $mform->addElement('select', 'gradingmode', get_string('gradingmode', 'qtype_dblab'), $modes);
        $mform->addElement('static', 'modehelp', '', get_string('modehelp', 'qtype_dblab'));

        $mform->addElement('textarea', 'referencesql', get_string('referencesql', 'qtype_dblab'), ['rows' => 4, 'cols' => 60]);
        $mform->setType('referencesql', PARAM_RAW);

        $mform->addElement('textarea', 'hiddenseedsql', get_string('hiddenseedsql', 'qtype_dblab'), ['rows' => 3, 'cols' => 60]);
        $mform->setType('hiddenseedsql', PARAM_RAW);

        $mform->addElement(
            'static',
            'testbuilder',
            get_string('testbuilder', 'qtype_dblab'),
            html_writer::div('', '', ['id' => 'dblab-test-builder-host'])
        );
        $PAGE->requires->js_call_amd(
            'qtype_dblab/edit',
            'init',
            ['dblab-test-builder-host', 'id_gradingconfig', (int) $this->context->id]
        );

        $mform->addElement('textarea', 'gradingconfig', get_string('gradingconfig', 'qtype_dblab'), ['rows' => 4, 'cols' => 60]);
        $mform->setType('gradingconfig', PARAM_RAW);
        $mform->setDefault('gradingconfig', '{"strictRowOrder": false, "strictColumnNames": false, "floatTolerance": 0.01}');

        $mform->addElement(
            'advcheckbox',
            'aihints',
            get_string('aihints', 'qtype_dblab'),
            get_string('aihints_desc', 'qtype_dblab')
        );
        $mform->addHelpButton('aihints', 'aihints', 'qtype_dblab');
        $mform->setDefault('aihints', 0);
    }

    /**
     * Validate grading configuration JSON and mode-specific required fields.
     *
     * @param array $data
     * @param array $files
     * @return array Errors by element name
     */
    public function validation($data, $files): array {
        $errors = parent::validation($data, $files);
        $mode = (string) ($data['gradingmode'] ?? 'select_result');
        $rawcfg = trim((string) ($data['gradingconfig'] ?? ''));
        $opts = [];
        if ($rawcfg !== '') {
            $decoded = json_decode($rawcfg, true);
            if (json_last_error() !== JSON_ERROR_NONE || !is_array($decoded)) {
                $errors['gradingconfig'] = get_string('invalidgradingconfig', 'qtype_dblab');
                return $errors;
            }
            $opts = $decoded;
        }

        $needsref = ['select_result', 'ra_result', 'routine_result', 'grants_state', 'er_model', 'nosql_result', 'nosql_state'];
        $ref = trim((string) ($data['referencesql'] ?? ''));
        if (in_array($mode, $needsref, true) && $ref === '') {
            $errors['referencesql'] = get_string('missingreferencesql', 'qtype_dblab');
        }

        if ($mode === 'normalization') {
            try {
                $relation = \qtype_dblab\local\normalize::parse_relation((string) ($opts['relation'] ?? ''));
                \qtype_dblab\local\normalize::parse_dependencies($relation['attributes'], (string) ($opts['fds'] ?? ''));
            } catch (\InvalidArgumentException $e) {
                $errors['gradingconfig'] = get_string('invalidnormalization', 'qtype_dblab');
            }
        } else if ($mode === 'er_model' && $ref !== '') {
            $er = json_decode($ref, true);
            if (!is_array($er) || ($er['schema'] ?? '') !== 'er-v1' || !is_array($er['entities'] ?? null)) {
                $errors['referencesql'] = get_string('invaliderreference', 'qtype_dblab');
            }
        } else if ($mode === 'nosql_result' || $mode === 'nosql_state') {
            $model = (string) ($opts['model'] ?? 'document');
            if (!in_array($model, ['document', 'kv', 'graph'], true)) {
                $errors['gradingconfig'] = get_string('invalidnosqlmodel', 'qtype_dblab');
            }
        }
        return $errors;
    }

    /**
     * Return the question type short name.
     *
     * @return string
     */
    public function qtype(): string {
        return 'dblab';
    }
}
