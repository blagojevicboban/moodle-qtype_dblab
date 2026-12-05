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

    /**
     * Verify that a trigger body is not cut at its semicolons and that actions set the trigger off.
     */
    public function test_trigger_state_after_actions(): void {
        $this->require_sqlite();
        $ref = "CREATE TRIGGER stock BEFORE INSERT ON stavke "
            . "WHEN NEW.kolicina > (SELECT zaliha FROM proizvodi WHERE id = NEW.proizvod_id) "
            . "BEGIN SELECT RAISE(ABORT, 'no stock'); END;";
        $insert = 'INSERT INTO stavke (porudzbina_id, proizvod_id, kolicina, cena_po_komadu) VALUES ';
        $cfg = [
            'dataset' => 'prodavnica',
            'gradingmode' => 'dml_state',
            'referencesql' => $ref,
            'gradingconfig' => json_encode([
                // The first action must be refused, the second one must pass.
                'actionSql' => $insert . '(4, 1, 100, 1); ' . $insert . '(4, 1, 2, 1);',
                'verificationQueries' => ['SELECT proizvod_id, kolicina FROM stavke ORDER BY id'],
            ]),
        ];
        $good = verifier::grade($cfg, "-- Mine.\ncreate temp trigger t before insert on stavke\n"
            . "when new.kolicina > (select zaliha from proizvodi where id = new.proizvod_id)\n"
            . "begin\n  select case when 1 then raise(abort, 'x') end;\nend;");
        $this->assertTrue($good['passed'], $good['message']);
        $missing = verifier::grade($cfg, 'SELECT 1;');
        $this->assertFalse($missing['passed']);
    }

    /**
     * Verify checks of indexes, views and triggers in the resulting schema.
     */
    public function test_schema_objects(): void {
        $this->require_sqlite();
        $cfg = [
            'dataset' => 'skola',
            'gradingmode' => 'ddl_schema',
            'gradingconfig' => json_encode([
                'expectedTables' => [['name' => 'ucenici', 'indexes' => [['columns' => ['prezime', 'ime']]]]],
                'expectedViews' => [['name' => 'v_ucenici', 'columns' => ['ime', 'prosek']]],
                'expectedTriggers' => [['table' => 'v_ucenici', 'timing' => 'INSTEAD OF', 'event' => 'UPDATE']],
            ]),
        ];
        $good = verifier::grade($cfg, 'CREATE INDEX i ON ucenici (prezime, ime); '
            . 'CREATE VIEW v_ucenici AS SELECT id, ime, prosek FROM ucenici; '
            . 'CREATE TRIGGER t INSTEAD OF UPDATE OF prosek ON v_ucenici BEGIN '
            . 'UPDATE ucenici SET prosek = NEW.prosek WHERE id = OLD.id; END');
        $this->assertTrue($good['passed'], $good['message']);
        $partial = verifier::grade($cfg, 'CREATE INDEX i ON ucenici (ime, prezime); '
            . 'CREATE VIEW v_ucenici AS SELECT ime, prosek FROM ucenici;');
        $this->assertFalse($partial['passed']);
        // Table, view and both columns pass; index order and the missing trigger do not.
        $this->assertSame('ddl_passed:4/6', $partial['message']);
    }
}
