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
 * Error of a relational algebra expression.
 *
 * @package    qtype_dblab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_dblab\local;

/**
 * An expression which cannot be translated. The codes are those of filter_dblab/engine/relalg.
 *
 * @package    qtype_dblab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class relalg_exception extends \Exception {
    /** @var string Message code. */
    public string $errorcode;

    /** @var string Offending text. */
    public string $detail;

    /**
     * Create the error.
     *
     * @param string $errorcode Message code
     * @param string $detail Offending text
     */
    public function __construct(string $errorcode, string $detail = '') {
        $this->errorcode = $errorcode;
        $this->detail = $detail;
        parent::__construct($detail === '' ? $errorcode : "{$errorcode}: {$detail}");
    }
}
