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
 * Thin entry point that lazy-loads the visual Test Builder on the qtype_dblab editing form.
 *
 * @module     qtype_dblab/edit
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Notification from 'core/notification';

/**
 * Mount the visual Test Builder lazily.
 *
 * @param {string} hostId DOM id of the builder container
 * @param {string} textareaId DOM id of the gradingconfig textarea
 * @param {number} [contextId] Context ID for AJAX test grading
 */
export const init = (hostId, textareaId, contextId = 0) => {
    import('qtype_dblab/edit-lazy')
        .then((mod) => mod.init(hostId, textareaId, contextId))
        .catch(Notification.exception);
};
