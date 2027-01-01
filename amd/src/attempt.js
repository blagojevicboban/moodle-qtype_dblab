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
 * Mounts the DBLab SQLite sandbox inside a Moodle quiz question attempt and syncs the answer field.
 *
 * @module     qtype_dblab/attempt
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Notification from 'core/notification';

/**
 * The model stored in the answer field, or null.
 *
 * @param {string} text
 * @returns {?Object}
 */
const parseJson = (text) => {
    try {
        const value = JSON.parse(text);
        return value && value.schema === 'er-v1' ? value : null;
    } catch (e) {
        return null;
    }
};

/**
 * Mount the optional Lab Tutor character (local_labtutor) on a DBLab quiz question when opted in.
 *
 * @param {HTMLElement} host
 * @param {Object} config
 * @param {number} questionid
 * @param {?Object} tutor
 */
const addTutor = (host, config, questionid, tutor) => {
    if (!tutor || config.engine === 'er') {
        return;
    }
    let lang = 'SQLite SQL';
    if (config.engine === 'mysql') {
        lang = 'MariaDB SQL';
    } else if (config.engine === 'nosql') {
        lang = 'NoSQL';
    }
    import('local_labtutor/avatar').then(({mount: mountTutor}) => mountTutor(host, {
        contextid: tutor.contextid,
        kind: 'dblab',
        name: tutor.name,
        ai: tutor.ai,
        openquiz: tutor.openquiz || '',
        speech: Boolean(tutor.speech),
        speechlang: tutor.speechlang || '',
        questionid,
        lang: () => lang,
        getWork: () => {
            const editor = host.querySelector('[data-region="sql-input"]');
            const query = editor ? editor.value : '';
            const schema = host.querySelector('[data-region="schema-tree"]')?.textContent?.replace(/\s+/g, ' ').trim() || '';
            return schema ? `${query}\n\n-- Schema: ${schema.slice(0, 1200)}`.trim() : query;
        },
        getProblem: () => {
            const out = host.querySelector('[data-region="sql-output"]');
            if (!out) {
                return '';
            }
            const err = out.querySelector('.alert-danger');
            return (err ? err.textContent : out.textContent).trim().slice(0, 1000);
        },
        getOutcome: () => (host.querySelector('[data-region="sql-output"] .alert-danger') ? 'error' : ''),
        runFirst: true,
    })).catch(() => null);
};

/**
 * Initialise a DBLab question attempt sandbox.
 *
 * @param {Object} params Parameters passed from PHP renderer
 * @param {string} params.hostId DOM id of sandbox mount host
 * @param {string} params.inputId DOM id of hidden Moodle answer textarea
 * @param {Object} params.config Public dblab-v1 configuration
 * @param {string} params.sqljsBase Base URL for sql.js WASM files
 * @param {number} [params.contextid] Context of the page, for the questions that run on the CodeLab runner
 * @param {number} [params.questionid] Question id for optional Lab Tutor
 * @param {?Object} [params.tutor] Lab Tutor config (local_labtutor), null when off
 */
export const init = ({hostId, inputId, config, sqljsBase, contextid = 0, questionid = 0, tutor = null}) => {
    const host = document.getElementById(hostId);
    const hiddenInput = document.getElementById(inputId);
    if (!host || !hiddenInput || host.dataset.dblabInit === '1') {
        return;
    }
    host.dataset.dblabInit = '1';

    if (config.engine === 'er') {
        // The answer is the model itself; the editor tells every change.
        const start = parseJson(hiddenInput.value);
        import('filter_dblab/ui/er_editor-lazy')
            .then(({mountErEditor}) => mountErEditor(host, {...config, model: start}, (model) => {
                hiddenInput.value = JSON.stringify(model);
            }))
            .catch(Notification.exception);
        return;
    }
    const mounters = {
        mysql: () => import('filter_dblab/ui/server_workspace-lazy')
            .then(({mountServerWorkspace}) => mountServerWorkspace(host, config, contextid)),
        nosql: () => import('filter_dblab/ui/nosql_workspace-lazy')
            .then(({mountNosqlWorkspace}) => mountNosqlWorkspace(host, config)),
    };
    const fallback = () => import('filter_dblab/ui/workspace-lazy')
        .then(({mountWorkspace}) => mountWorkspace(host, config, sqljsBase));
    const mounted = (mounters[config.engine] ?? fallback)();
    mounted.then(() => {
        const editor = host.querySelector('[data-region="sql-input"]');
        if (!editor) {
            return;
        }
        const sync = () => {
            hiddenInput.value = editor.value;
        };
        editor.addEventListener('input', sync);
        editor.addEventListener('change', sync);
        sync();
        addTutor(host, config, questionid, tutor);
        return;
    }).catch(Notification.exception);
};
