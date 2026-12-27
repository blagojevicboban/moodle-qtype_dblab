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
 * Contextual two-way visual Test Builder and AJAX grading tester for qtype_dblab.
 *
 * @module     qtype_dblab/edit-lazy
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Ajax from 'core/ajax';
import Notification from 'core/notification';
import {getString} from 'core/str';
import Templates from 'core/templates';

const parseCsvList = (raw) => String(raw || '').split(',').map((s) => s.trim()).filter(Boolean);
const parseLines = (raw) => String(raw || '').split(/\r?\n/).map((s) => s.trim()).filter(Boolean);

const groupForMode = (mode) => {
    if (mode === 'select_result' || mode === 'ra_result' || mode === 'sql_constraints') {
        return 'sql';
    }
    if (mode === 'dml_state') {
        return 'dml';
    }
    if (mode === 'normalization') {
        return 'normalization';
    }
    if (mode === 'nosql_result' || mode === 'nosql_state') {
        return 'nosql';
    }
    if (mode === 'routine_result') {
        return 'routine';
    }
    return 'jsononly';
};

/**
 * Mount the contextual Test Builder above the gradingconfig JSON textarea with two-way sync.
 *
 * @param {string} hostId DOM id of the builder container
 * @param {string} textareaId DOM id of the gradingconfig textarea
 * @param {number} [contextId] Context ID for AJAX test grading
 */
export const init = (hostId, textareaId, contextId = 0) => {
    const host = document.getElementById(hostId);
    const textarea = document.getElementById(textareaId);
    if (!host || !textarea || host.dataset.tbInit === '1') {
        return;
    }
    host.dataset.tbInit = '1';

    Templates.renderForPromise('qtype_dblab/test_builder', {uniqid: hostId}).then(({html, js}) => {
        Templates.replaceNodeContents(host, html, js);

        const modeSelect = document.getElementById('id_gradingmode');
        const q = (sel) => host.querySelector(sel);
        const groups = host.querySelectorAll('[data-tb-group]');

        const elOrder = q('[data-tb="strictRowOrder"]');
        const elCols = q('[data-tb="strictColumnNames"]');
        const elTol = q('[data-tb="floatTolerance"]');
        const elReq = q('[data-tb="requiredClauses"]');
        const elForb = q('[data-tb="forbiddenKeywords"]');
        const elVq = q('[data-tb="verificationQueries"]');
        const elRel = q('[data-tb="relation"]');
        const elFds = q('[data-tb="fds"]');
        const elAsks = [...host.querySelectorAll('[data-tb-ask]')];
        const elNModel = q('[data-tb="nosqlModel"]');
        const elNDs = q('[data-tb="nosqlDataset"]');
        const elNOrder = q('[data-tb="nosqlIgnoreOrder"]');
        const elNCalls = q('[data-tb="nosqlCalls"]');
        const elNHCalls = q('[data-tb="nosqlHiddenCalls"]');
        const elNSub = q('[data-tb-sub="nosql-calls"]');
        const elROrder = q('[data-tb="routineIgnoreOrder"]');
        const elRCalls = q('[data-tb="routineCalls"]');
        const elRHCalls = q('[data-tb="routineHiddenCalls"]');
        const testBtn = q('[data-tb="test-btn"]');
        const testRes = q('[data-tb="test-result"]');

        const currentMode = () => (modeSelect ? modeSelect.value : 'select_result');

        const updateVisibility = () => {
            const mode = currentMode();
            const active = groupForMode(mode);
            groups.forEach((g) => g.classList.toggle('d-none', g.dataset.tbGroup !== active));
            if (elNSub) {
                elNSub.classList.toggle('d-none', mode !== 'nosql_state');
            }
        };

        const setVal = (el, val) => {
            if (el) {
                el.value = val;
            }
        };
        const setChk = (el, val) => {
            if (el) {
                el.checked = Boolean(val);
            }
        };
        const listStr = (arr, sep) => (Array.isArray(arr) ? arr.join(sep) : '');

        const syncFromJson = () => {
            let cfg = {};
            try {
                cfg = JSON.parse(textarea.value || '{}') || {};
            } catch (e) {
                return;
            }
            setChk(elOrder, cfg.strictRowOrder);
            setChk(elCols, cfg.strictColumnNames);
            if (cfg.floatTolerance !== undefined) {
                setVal(elTol, String(cfg.floatTolerance));
            }
            setVal(elReq, listStr(cfg.requiredClauses, ', '));
            setVal(elForb, listStr(cfg.forbiddenKeywords, ', '));
            setVal(elVq, listStr(cfg.verificationQueries, '\n'));
            setVal(elRel, String(cfg.relation || ''));
            setVal(elFds, String(cfg.fds || ''));
            const ask = Array.isArray(cfg.ask) ? cfg.ask : ['keys', 'nf', 'decomposition'];
            elAsks.forEach((cb) => {
                cb.checked = ask.includes(cb.dataset.tbAsk);
            });
            if (cfg.model) {
                setVal(elNModel, String(cfg.model));
            }
            setVal(elNDs, String(cfg.dataset || ''));
            setChk(elNOrder, cfg.ignoreRowOrder);
            setVal(elNCalls, listStr(cfg.calls, '\n'));
            setVal(elNHCalls, listStr(cfg.hiddenCalls, '\n'));
            setChk(elROrder, cfg.ignoreRowOrder);
            setVal(elRCalls, listStr(cfg.calls, '\n'));
            setVal(elRHCalls, listStr(cfg.hiddenCalls, '\n'));
        };

        const syncToJson = () => {
            let cfg = {};
            try {
                cfg = JSON.parse(textarea.value || '{}') || {};
            } catch (e) {
                cfg = {};
            }
            const group = groupForMode(currentMode());
            if (group === 'sql') {
                cfg.strictRowOrder = Boolean(elOrder?.checked);
                cfg.strictColumnNames = Boolean(elCols?.checked);
                const tol = parseFloat(elTol?.value);
                cfg.floatTolerance = Number.isFinite(tol) ? tol : 0.01;
                const req = parseCsvList(elReq?.value);
                if (req.length) {
                    cfg.requiredClauses = req;
                } else {
                    delete cfg.requiredClauses;
                }
                const forb = parseCsvList(elForb?.value);
                if (forb.length) {
                    cfg.forbiddenKeywords = forb;
                } else {
                    delete cfg.forbiddenKeywords;
                }
            } else if (group === 'dml') {
                const vq = parseLines(elVq?.value);
                if (vq.length) {
                    cfg.verificationQueries = vq;
                } else {
                    delete cfg.verificationQueries;
                }
            } else if (group === 'normalization') {
                cfg.relation = String(elRel?.value || '').trim();
                cfg.fds = String(elFds?.value || '').trim();
                cfg.ask = elAsks.filter((cb) => cb.checked).map((cb) => cb.dataset.tbAsk);
            } else if (group === 'nosql') {
                cfg.model = String(elNModel?.value || 'document');
                const ds = String(elNDs?.value || '').trim();
                if (ds) {
                    cfg.dataset = ds;
                } else {
                    delete cfg.dataset;
                }
                cfg.ignoreRowOrder = Boolean(elNOrder?.checked);
                if (currentMode() === 'nosql_state') {
                    cfg.calls = parseLines(elNCalls?.value);
                    cfg.hiddenCalls = parseLines(elNHCalls?.value);
                }
            } else if (group === 'routine') {
                cfg.ignoreRowOrder = Boolean(elROrder?.checked);
                cfg.calls = parseLines(elRCalls?.value);
                cfg.hiddenCalls = parseLines(elRHCalls?.value);
            }
            textarea.value = JSON.stringify(cfg, null, 2);
        };

        updateVisibility();
        syncFromJson();

        const inputs = [
            elOrder, elCols, elTol, elReq, elForb, elVq, elRel, elFds, ...elAsks,
            elNModel, elNDs, elNOrder, elNCalls, elNHCalls, elROrder, elRCalls, elRHCalls,
        ];
        inputs.forEach((input) => {
            input?.addEventListener('change', syncToJson);
            input?.addEventListener('input', syncToJson);
        });
        textarea.addEventListener('blur', syncFromJson);
        modeSelect?.addEventListener('change', () => {
            updateVisibility();
            syncFromJson();
        });

        if (testBtn && testRes) {
            testBtn.addEventListener('click', async() => {
                if (!contextId) {
                    return;
                }
                testBtn.disabled = true;
                testRes.className = 'small text-muted';
                testRes.textContent = await getString('tb_testing', 'qtype_dblab');
                try {
                    const [res] = Ajax.call([{
                        methodname: 'qtype_dblab_test_grading',
                        args: {
                            contextid: contextId,
                            dataset: document.getElementById('id_dataset')?.value || 'school',
                            customschemasql: document.getElementById('id_customschemasql')?.value || '',
                            gradingmode: currentMode(),
                            referencesql: document.getElementById('id_referencesql')?.value || '',
                            hiddenseedsql: document.getElementById('id_hiddenseedsql')?.value || '',
                            gradingconfig: textarea.value || '{}',
                            sampleanswer: '',
                        },
                    }]);
                    const data = await res;
                    const pct = Math.round((data.fraction || 0) * 100);
                    testRes.className = data.passed ? 'small text-success fw-semibold' : 'small text-danger fw-semibold';
                    testRes.textContent = `${pct}% — ${data.message}`;
                } catch (err) {
                    testRes.className = 'small text-danger';
                    testRes.textContent = err?.message || String(err);
                } finally {
                    testBtn.disabled = false;
                }
            });
        }
        return;
    }).catch(Notification.exception);
};
