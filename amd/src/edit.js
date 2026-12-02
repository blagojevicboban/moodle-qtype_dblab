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
 * Two-way visual Test Builder controller for the qtype_dblab question editing form.
 *
 * @module     qtype_dblab/edit
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Templates from 'core/templates';
import Notification from 'core/notification';

/**
 * Parse a comma-separated list of SQL clauses into a clean string array.
 *
 * @param {string} raw Comma-separated input
 * @returns {string[]}
 */
const parseCsvList = (raw) => String(raw || '')
    .split(',')
    .map((s) => s.trim())
    .filter(Boolean);

/**
 * Mount the visual Test Builder above the gradingconfig JSON textarea with two-way sync.
 *
 * @param {string} hostId DOM id of the builder container
 * @param {string} textareaId DOM id of the gradingconfig textarea
 */
export const init = (hostId, textareaId) => {
    const host = document.getElementById(hostId);
    const textarea = document.getElementById(textareaId);
    if (!host || !textarea || host.dataset.tbInit === '1') {
        return;
    }
    host.dataset.tbInit = '1';

    Templates.renderForPromise('qtype_dblab/test_builder', {uniqid: hostId}).then(({html, js}) => {
        Templates.replaceNodeContents(host, html, js);

        const elOrder = host.querySelector('[data-tb="strictRowOrder"]');
        const elCols = host.querySelector('[data-tb="strictColumnNames"]');
        const elTol = host.querySelector('[data-tb="floatTolerance"]');
        const elReq = host.querySelector('[data-tb="requiredClauses"]');
        const elForb = host.querySelector('[data-tb="forbiddenKeywords"]');

        const syncFromJson = () => {
            let cfg = {};
            try {
                cfg = JSON.parse(textarea.value || '{}') || {};
            } catch (e) {
                return;
            }
            if (elOrder) {
                elOrder.checked = Boolean(cfg.strictRowOrder);
            }
            if (elCols) {
                elCols.checked = Boolean(cfg.strictColumnNames);
            }
            if (elTol && cfg.floatTolerance !== undefined) {
                elTol.value = String(cfg.floatTolerance);
            }
            if (elReq) {
                elReq.value = Array.isArray(cfg.requiredClauses) ? cfg.requiredClauses.join(', ') : '';
            }
            if (elForb) {
                elForb.value = Array.isArray(cfg.forbiddenKeywords) ? cfg.forbiddenKeywords.join(', ') : '';
            }
        };

        const syncToJson = () => {
            let cfg = {};
            try {
                cfg = JSON.parse(textarea.value || '{}') || {};
            } catch (e) {
                cfg = {};
            }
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
            textarea.value = JSON.stringify(cfg, null, 2);
        };

        syncFromJson();
        [elOrder, elCols, elTol, elReq, elForb].forEach((input) => {
            input?.addEventListener('change', syncToJson);
            input?.addEventListener('input', syncToJson);
        });
        textarea.addEventListener('blur', syncFromJson);
        return;
    }).catch(Notification.exception);
};
