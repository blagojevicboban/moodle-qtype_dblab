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

use qtype_dblab\local\dbtests;
use qtype_dblab\local\verifier;

/**
 * Tests of the reading of database tests and of the grading mode db_tests.
 *
 * @package    qtype_dblab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_dblab\local\dbtests
 * @covers     \qtype_dblab\local\verifier
 */
final class dbtests_test extends \advanced_testcase {
    /** @var string Correct schema. */
    private const GOOD = 'CREATE TABLE stavka (id INTEGER PRIMARY KEY, kolicina INTEGER CHECK (kolicina > 0));'
        . ' INSERT INTO stavka VALUES (1, 5);';

    /** @var string Broken variants: no CHECK, and a table without the key. */
    private const BROKEN = [
        'CREATE TABLE stavka (id INTEGER PRIMARY KEY, kolicina INTEGER); INSERT INTO stavka VALUES (1, 5);',
        'CREATE TABLE stavka (id INTEGER, kolicina INTEGER CHECK (kolicina > 0)); INSERT INTO stavka VALUES (1, 5);',
    ];

    public function test_parse(): void {
        $read = dbtests::parse("-- test: refused\nINSERT INTO stavka VALUES (2, -5);\n-- expect error\n"
            . "-- check: SELECT COUNT(*) FROM stavka\n-- rows: [[1]]\n\n-- test: two\nSELECT 1;\n");
        $this->assertSame('', $read['error']);
        $this->assertSame('refused', $read['tests'][0]['name']);
        $this->assertTrue($read['tests'][0]['expectError']);
        $this->assertSame('INSERT INTO stavka VALUES (2, -5);', $read['tests'][0]['action']);
        $this->assertSame([[1]], $read['tests'][0]['rows']);
        $this->assertNull($read['tests'][1]['rows']);
        $this->assertSame('empty', dbtests::parse('SELECT 1')['error']);
        $this->assertSame('rows', dbtests::parse("-- test: a\nSELECT 1;\n-- check: SELECT 1\n-- rows: nope")['error']);
        $this->assertSame('check', dbtests::parse("-- test: a\nSELECT 1;\n-- rows: [[1]]")['error']);
    }

    public function test_grade(): void {
        $this->resetAfterTest();
        $cfg = [
            'gradingmode' => 'db_tests',
            'customschemasql' => self::GOOD,
            'gradingconfig' => json_encode(['broken' => self::BROKEN]),
        ];
        $refused = "-- test: negative refused\nINSERT INTO stavka VALUES (2, -5);\n-- expect error\n";
        $duplicate = "-- test: duplicate key refused\nINSERT INTO stavka VALUES (1, 7);\n-- expect error\n";
        $always = "-- test: always passes\nSELECT 1;\n";
        $wrong = "-- test: wrong on the correct schema\nSELECT 1;\n-- check: SELECT COUNT(*) FROM stavka\n-- rows: [[9]]\n";

        $both = verifier::grade($cfg, $refused . $duplicate);
        $this->assertSame(1.0, $both['fraction'], $both['message']);
        $this->assertTrue($both['passed']);

        // The first variant (no CHECK) is caught, the second one (no key) is not.
        $half = verifier::grade($cfg, $refused);
        $this->assertSame(0.5, $half['fraction']);
        $this->assertSame('dbtests_caught:1/2;invalid:0', $half['message']);

        // A test which always passes earns nothing.
        $this->assertSame(0.0, verifier::grade($cfg, $always)['fraction']);

        // A test which fails on the correct schema does not count and is reported.
        $bad = verifier::grade($cfg, $refused . $duplicate . $wrong);
        $this->assertSame(1.0, $bad['fraction']);
        $this->assertFalse($bad['passed']);
        $this->assertSame('dbtests_caught:2/2;invalid:1', $bad['message']);

        $this->assertSame('dbtests_syntax:empty', verifier::grade($cfg, 'SELECT 1')['message']);
        $this->assertSame('missing_broken', verifier::grade(['gradingconfig' => '{}'] + $cfg, $refused)['message']);
        $this->assertStringStartsWith('forbidden_sql', verifier::grade($cfg, "-- test: a\nATTACH DATABASE 'x' AS y;\n")['message']);
    }
}
