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

use qtype_dblab\local\grants;
use qtype_dblab\local\verifier;

/**
 * Tests of the reading of GRANT and REVOKE and of the grading mode grants_state.
 *
 * @package    qtype_dblab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_dblab\local\grants
 * @covers     \qtype_dblab\local\verifier
 */
final class grants_test extends \advanced_testcase {
    public function test_parse_grant_and_revoke(): void {
        $parsed = grants::parse("-- Ana reads\nGRANT SELECT, INSERT ON knjiga TO 'ana'@'localhost';\n"
            . "GRANT SELECT (naslov), UPDATE (naslov, id) ON zbirka.knjiga TO ana, marko;\n"
            . "REVOKE INSERT ON TABLE knjiga FROM ana; GRANT EXECUTE ON PROCEDURE p TO marko; GRANT SELECT ON *.* TO ana");
        $this->assertSame([
            ['grant' => ['account' => 'ana', 'privileges' => ['SELECT', 'INSERT'], 'table' => 'knjiga']],
            ['grant' => ['account' => 'ana', 'privileges' => ['SELECT'], 'table' => 'knjiga', 'columns' => ['naslov']]],
            ['grant' => ['account' => 'ana', 'privileges' => ['UPDATE'], 'table' => 'knjiga', 'columns' => ['naslov', 'id']]],
            ['grant' => ['account' => 'marko', 'privileges' => ['SELECT'], 'table' => 'knjiga', 'columns' => ['naslov']]],
            ['grant' => ['account' => 'marko', 'privileges' => ['UPDATE'], 'table' => 'knjiga', 'columns' => ['naslov', 'id']]],
            ['revoke' => ['account' => 'ana', 'privileges' => ['INSERT'], 'table' => 'knjiga']],
            ['grant' => ['account' => 'marko', 'privileges' => ['EXECUTE'], 'procedure' => 'p']],
            ['grant' => ['account' => 'ana', 'privileges' => ['SELECT']]],
        ], $parsed['steps']);
    }

    /**
     * Scripts which are not read are refused with a code.
     *
     * @dataProvider unsupported_provider
     * @param string $script
     * @param string $code
     */
    public function test_parse_refuses(string $script, string $code): void {
        $this->assertStringStartsWith($code . ':', grants::parse($script)['error']);
    }

    /**
     * Scripts which are not read.
     *
     * @return array
     */
    public static function unsupported_provider(): array {
        return [
            'drop' => ['DROP TABLE knjiga', 'syntax'],
            'all' => ['GRANT ALL PRIVILEGES ON knjiga TO ana', 'privileges'],
            'grant option' => ['GRANT SELECT ON knjiga TO ana WITH GRANT OPTION', 'grantoption'],
            'columns on database' => ['GRANT SELECT (a) ON * TO ana', 'columns'],
            'bad account' => ['GRANT SELECT ON knjiga TO "x y"', 'account'],
            'empty' => ["-- nothing\n", 'empty'],
        ];
    }

    /**
     * A fake runner which keeps the grants of the steps and answers the checks as MariaDB would.
     */
    private function fake_runner(): void {
        verifier::$sqlrunner = function (string $program, string $setup = '', ?array $steps = null): array {
            $table = [];
            $columns = [];
            $out = '';
            foreach ($steps ?? [] as $step) {
                $kind = array_key_first($step);
                if (in_array($kind, ['grant', 'revoke'], true)) {
                    $spec = $step[$kind];
                    $has = in_array('SELECT', $spec['privileges'], true);
                    if (isset($spec['columns'])) {
                        foreach ($spec['columns'] as $column) {
                            $columns[$spec['account']][$column] = $kind === 'grant' && $has;
                        }
                    } else if ($has) {
                        $table[$spec['account']] = $kind === 'grant';
                    }
                    continue;
                }
                preg_match("/AS '(@@dblab-[0-9a-f]+:\\d+)'/", $step['sql'], $m);
                $account = $step['as'] ?? '';
                $allowed = str_contains($step['sql'], 'SELECT *')
                    ? !empty($table[$account])
                    : !empty($table[$account]) || !empty($columns[$account]['naslov']);
                $out .= "+---+\n| " . $m[1] . " |\n+---+\n| NULL |\n+---+\n"
                . ($allowed ? "+---+\n| ok |\n+---+\n| ok |\n+---+\n" : '');
            }
            return ['status' => 'ok', 'stdout' => $out, 'stderr' => ''];
        };
    }

    public function test_grants_state(): void {
        $this->resetAfterTest();
        $this->fake_runner();
        $cfg = [
            'gradingmode' => 'grants_state',
            'customschemasql' => 'CREATE TABLE knjiga (id INT, naslov VARCHAR(50));',
            'referencesql' => 'GRANT SELECT (naslov) ON knjiga TO ana;',
            'gradingconfig' => json_encode([
                'checks' => [['as' => 'ana', 'sql' => 'SELECT naslov FROM knjiga;']],
                'hiddenChecks' => [
                    ['as' => 'ana', 'sql' => 'SELECT * FROM knjiga'],
                    ['as' => 'marko', 'sql' => 'SELECT naslov FROM knjiga'],
                ],
            ]),
        ];
        $good = verifier::grade($cfg, "GRANT SELECT (naslov) ON knjiga TO 'ana'@'localhost';");
        $this->assertTrue($good['passed'], $good['message']);
        // Too much: the whole table is readable, so the check of * differs.
        $toomuch = verifier::grade($cfg, 'GRANT SELECT ON knjiga TO ana');
        $this->assertSame(['grants_passed:2/3', false], [$toomuch['message'], $toomuch['passed']]);
        // Nothing granted: the first check differs.
        $nothing = verifier::grade($cfg, 'GRANT SELECT (naslov) ON knjiga TO marko');
        $this->assertSame('grants_passed:1/3', $nothing['message']);
        $this->assertStringStartsWith('grants_syntax', verifier::grade($cfg, 'SELECT 1')['message']);
        $nochecks = verifier::grade(['gradingconfig' => '{}'] + $cfg, 'GRANT SELECT ON knjiga TO ana');
        $this->assertSame('missing_checks', $nochecks['message']);
        verifier::$sqlrunner = null;
    }
}
