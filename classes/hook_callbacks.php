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

namespace qtype_dblab;

/**
 * Hook callbacks for qtype_dblab.
 *
 * @package    qtype_dblab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class hook_callbacks {
    /**
     * Allow local_labtutor hints on DBLab quiz questions where the teacher opted in via aihints.
     *
     * @param \local_labtutor\hook\question_hints_allowed $hook
     */
    public static function question_hints_allowed(\local_labtutor\hook\question_hints_allowed $hook): void {
        global $DB;
        if ($DB->record_exists('qtype_dblab_options', ['questionid' => $hook->questionid, 'aihints' => 1])) {
            $hook->allow();
        }
    }
}
