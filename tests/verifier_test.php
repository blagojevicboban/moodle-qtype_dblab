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
 * PHPUnit tests for the isolated SQLite verifier.
 *
 * @package    qtype_dblab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_dblab;

use qtype_dblab\local\verifier;

/**
 * Tests for verifier::grade() across SELECT, anti-hardcode, DML, DDL and timeout isolation.
 *
 * @package    qtype_dblab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_dblab\local\verifier
 */
final class verifier_test extends \advanced_testcase {
    /**
     * Skip execution tests cleanly when pdo_sqlite is not installed on the host.
     */
    private function require_sqlite(): void {
        $env = verifier::check_environment();
        if (!$env['available']) {
            $this->markTestSkipped('SQLite verifier environment unavailable: ' . $env['reason']);
        }
    }

    /**
     * Verify SELECT comparison and anti-hardcode hidden seed detection.
     */
    public function test_select_and_anti_hardcode(): void {
        $this->require_sqlite();
        $cfg = [
            'dataset' => 'skola',
            'gradingmode' => 'select_result',
            'referencesql' => 'SELECT ime, prosek FROM ucenici WHERE prosek > 4.90 ORDER BY prosek DESC;',
            'hiddenseedsql' => "INSERT INTO ucenici (id, ime, prezime, godiste, prosek, odeljenje_id) "
                . "VALUES (99, 'Test', 'X', 2009, 4.99, 1);",
            'gradingconfig' => '{"strictRowOrder": true}',
        ];
        $good = verifier::grade($cfg, 'SELECT ime, prosek FROM ucenici WHERE prosek > 4.9 ORDER BY prosek DESC;');
        $this->assertTrue($good['passed']);
        $this->assertSame(1.0, $good['fraction']);

        $hardcoded = verifier::grade($cfg, "SELECT 'Nikola' AS ime, 4.95 AS prosek UNION ALL SELECT 'Ana', 4.92;");
        $this->assertFalse($hardcoded['passed']);
        $this->assertSame(0.5, $hardcoded['fraction']);
    }

    /**
     * Verify infinite recursive CTE is killed by the child-process hard timeout.
     */
    public function test_timeout_kills_infinite_cte(): void {
        $this->require_sqlite();
        $res = verifier::run_worker([
            'seedSql' => '',
            'sql' => 'WITH RECURSIVE cnt(x) AS (SELECT 1 UNION ALL SELECT x + 1 FROM cnt) SELECT COUNT(*) FROM cnt;',
        ], 0.5);
        $this->assertFalse($res['ok']);
        $this->assertTrue(!empty($res['timeout']));
    }
}
