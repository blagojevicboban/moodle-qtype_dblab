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

use qtype_dblab\local\feedback;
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
                'expectedViews' => [['name' => 'v_ucenici', 'columns' => ['ime', 'prosek'], 'extraColumns' => true]],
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

    /**
     * Columns of a view which were not asked for cost one check, unless the question allows them.
     */
    public function test_view_extra_columns(): void {
        $this->require_sqlite();
        $grade = function (string $select, array $extra = []): array {
            $view = ['name' => 'v_ucenici', 'columns' => ['ime', 'Prosek']] + $extra;
            $config = json_encode(['expectedViews' => [$view]]);
            $cfg = ['dataset' => 'skola', 'gradingmode' => 'ddl_schema', 'gradingconfig' => $config];
            return verifier::grade($cfg, "CREATE VIEW v_ucenici AS SELECT {$select} FROM ucenici;");
        };
        $this->assertSame(1.0, $grade('prosek, ime')['fraction']);
        $all = $grade('*');
        $this->assertFalse($all['passed']);
        $this->assertSame(['ddl_passed:3/4', 0.75], [$all['message'], $all['fraction']]);
        $this->assertSame('ddl_passed:2/3', $grade('ime')['message']);
        $this->assertTrue($grade('*', ['extraColumns' => true])['passed']);
    }

    /**
     * A constant gets no marks, although it is right for one of the calls; a partly right function keeps its marks.
     */
    public function test_routine_constant(): void {
        $this->resetAfterTest();
        verifier::$sqlrunner = function (string $program): array {
            preg_match_all("/AS '(@@dblab-[0-9a-f]+:\\d+)';\nSELECT (f\((-?\d+), (-?\d+)\))/", $program, $m, PREG_SET_ORDER);
            $table = function (string $head, string $value): string {
                $line = '+' . str_repeat('-', max(strlen($head), strlen($value)) + 2) . "+\n";
                return $line . "| {$head} |\n" . $line . "| {$value} |\n" . $line;
            };
            $out = '';
            foreach ($m as [, $marker, $call, $a, $b]) {
                $value = str_contains($program, 'RETURN 5') ? 5 : (str_contains($program, 'ABS') ? abs($a + $b) : $a + $b);
                $out .= $table($marker, 'NULL') . $table($call, (string) $value);
            }
            return ['status' => 'ok', 'stdout' => $out, 'stderr' => ''];
        };
        $cfg = [
            'gradingmode' => 'routine_result',
            'referencesql' => 'CREATE FUNCTION f(a INT, b INT) RETURNS INT RETURN a + b;',
            'gradingconfig' => '{"calls": ["SELECT f(2, 3);"], "hiddenCalls": ["SELECT f(10, 7)", "SELECT f(-4, 1)"]}',
        ];
        $constant = verifier::grade($cfg, 'CREATE FUNCTION f(a INT, b INT) RETURNS INT RETURN 5;');
        $this->assertSame(['routine_constant', 0.0, false], [$constant['message'], $constant['fraction'], $constant['passed']]);
        $this->assertSame(get_string('feedback_routine_constant', 'qtype_dblab'), feedback::text($constant));
        $partial = verifier::grade($cfg, 'CREATE FUNCTION f(a INT, b INT) RETURNS INT RETURN ABS(a + b);');
        $this->assertSame('routine_passed:2/3', $partial['message']);
        $this->assertTrue(verifier::grade($cfg, $cfg['referencesql'])['passed']);
        // When the right result is the same for every call, a constant may be right.
        $same = ['gradingconfig' => '{"calls": ["SELECT f(2, 3)", "SELECT f(1, 4)"]}'] + $cfg;
        $this->assertTrue(verifier::grade($same, 'CREATE FUNCTION f(a INT, b INT) RETURNS INT RETURN 5;')['passed']);
        verifier::$sqlrunner = null;
    }

    /**
     * A fake runner: the output of every call is 5 for "a + b" and 6 for "a * b" in the code; "BROKEN" is a syntax error.
     */
    private function fake_runner(): void {
        verifier::$sqlrunner = function (string $program): array {
            if (str_contains($program, 'BROKEN')) {
                return ['status' => 'runtime', 'stdout' => '', 'stderr' => "ERROR 1064 (42000): You have an error\nmore"];
            }
            preg_match_all("/AS '(@@dblab-[0-9a-f]+:\\d+)'/", $program, $m);
            $value = str_contains($program, 'a + b') ? 5 : 6;
            $out = '';
            foreach ($m[1] as $i => $marker) {
                // The hidden call (the second) differs for the code which adds 0 instead of a.
                $v = ($i === 1 && str_contains($program, 'a + 0')) ? 7 : $value;
                $out .= "+---+\n| " . $marker . " |\n+---+\n| NULL |\n+---+\n+---+\n| r |\n+---+\n| " . $v . " |\n+---+\n";
            }
            return ['status' => 'ok', 'stdout' => $out, 'stderr' => ''];
        };
    }

    /**
     * Functions of MariaDB: the output of the calls is compared with the reference, hidden calls included.
     */
    public function test_routine_result(): void {
        $this->resetAfterTest();
        $this->fake_runner();
        $cfg = [
            'gradingmode' => 'routine_result',
            'customschemasql' => 'CREATE TABLE t (id INT);',
            'referencesql' => 'CREATE FUNCTION f(a INT, b INT) RETURNS INT RETURN a + b;',
            'gradingconfig' => '{"calls": ["SELECT f(2, 3);"], "hiddenCalls": ["SELECT f(0, 5)"]}',
        ];
        $good = verifier::grade($cfg, 'CREATE FUNCTION f(a INT, b INT) RETURNS INT RETURN b + a + b - b; -- a + b');
        $this->assertTrue($good['passed'], $good['message']);
        $wrong = verifier::grade($cfg, 'CREATE FUNCTION f(a INT, b INT) RETURNS INT RETURN a * b;');
        $this->assertFalse($wrong['passed']);
        $this->assertSame('routine_passed:0/2', $wrong['message']);
        // Right on the visible call only: half of the points.
        $half = verifier::grade($cfg, 'CREATE FUNCTION f(a INT, b INT) RETURNS INT RETURN a + 0; -- a + b');
        $this->assertSame(0.5, $half['fraction']);
        // An error of the student's code is reported by its first line.
        $broken = verifier::grade($cfg, 'BROKEN');
        $this->assertSame(['ERROR 1064 (42000): You have an error', 0.0], [$broken['message'], $broken['fraction']]);
        $none = verifier::grade(['gradingconfig' => '{}'] + $cfg, 'x');
        $this->assertSame('missing_calls', $none['message']);
        verifier::$sqlrunner = null;
    }

    /**
     * A student cannot print the output of a call: the marker is different in every grading.
     */
    public function test_routine_marker_is_not_guessable(): void {
        $this->resetAfterTest();
        $programs = [];
        verifier::$sqlrunner = function (string $program) use (&$programs): array {
            $programs[] = $program;
            return ['status' => 'ok', 'stdout' => '', 'stderr' => ''];
        };
        $cfg = ['gradingmode' => 'routine_result', 'referencesql' => 'x', 'gradingconfig' => '{"calls": ["SELECT 1"]}'];
        verifier::grade($cfg, 'y');
        verifier::grade($cfg, 'y');
        preg_match('/@@dblab-[0-9a-f]{16}:/', $programs[0], $a);
        preg_match('/@@dblab-[0-9a-f]{16}:/', $programs[1], $b);
        $this->assertNotSame($a[0], $b[0]);
        verifier::$sqlrunner = null;
    }
}
