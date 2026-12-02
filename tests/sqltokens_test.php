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
 * PHPUnit tests for qtype_dblab SQL tokenizer and safety checks.
 *
 * @package    qtype_dblab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_dblab;

use qtype_dblab\local\sqltokens;

/**
 * Tests for sqltokens safety and constraint checking.
 *
 * @package    qtype_dblab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_dblab\local\sqltokens
 */
final class sqltokens_test extends \advanced_testcase {
    /**
     * Forbidden constructs inside comments or strings must not trigger false positives.
     */
    public function test_ignores_comments_and_strings(): void {
        $sql = "-- ATTACH DATABASE '/tmp/x' AS x\n/* PRAGMA writable_schema = ON */ SELECT 'ATTACH VACUUM INTO' AS msg;";
        $this->assertNull(sqltokens::find_forbidden($sql));
    }

    /**
     * Real forbidden SQLite constructs must be blocked.
     */
    public function test_blocks_dangerous_constructs(): void {
        $this->assertSame('ATTACH', sqltokens::find_forbidden("ATTACH DATABASE ':memory:' AS extra;"));
        $this->assertSame('VACUUM INTO', sqltokens::find_forbidden("VACUUM INTO '/tmp/dump.db';"));
        $this->assertSame('PRAGMA WRITABLE_SCHEMA', sqltokens::find_forbidden('PRAGMA writable_schema = 1;'));
        $this->assertNull(sqltokens::find_forbidden('PRAGMA table_info(ucenici);'));
    }

    /**
     * Required and forbidden clauses work over tokenized SQL.
     */
    public function test_check_constraints(): void {
        $sql = 'SELECT u.ime FROM ucenici u JOIN odeljenja o ON o.id = u.odeljenje_id GROUP BY o.id;';
        $this->assertSame([], sqltokens::check_constraints($sql, ['JOIN', 'GROUP BY'], ['SELECT *']));
        $this->assertSame(
            ['missing:HAVING', 'forbidden:SELECT *'],
            sqltokens::check_constraints('SELECT * FROM ucenici;', ['HAVING'], ['SELECT *'])
        );
    }
}
