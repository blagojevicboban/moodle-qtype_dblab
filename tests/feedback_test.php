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

namespace qtype_dblab;

use qtype_dblab\local\feedback;
use qtype_dblab\local\verifier;

/**
 * Tests of the sentences shown for a wrong answer.
 *
 * @package    qtype_dblab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_dblab\local\feedback
 */
final class feedback_test extends \advanced_testcase {
    /**
     * Message of the verifier, its details and a part of the sentence.
     *
     * @return array
     */
    public static function messages(): array {
        return [
            ['er_passed:10/12', [], 'Checks passed: 10 of 12.'],
            ['ddl_passed:2/5', [], 'Checks passed: 2 of 5.'],
            ['nosql_passed:2/3', [], '2 of 3 checks give the same result'],
            ['wrong_result', [], 'The result differs from the reference.'],
            ['row_mismatch:4', [], 'Row 4 is not the expected one.'],
            ['row_count_mismatch', [], 'expected number of rows'],
            ['row_set_mismatch', [], 'Some rows'],
            ['column_count_mismatch', [], 'expected number of columns'],
            ['column_names_mismatch', [], 'names of the columns'],
            ['hidden_row_mismatch:1', [], 'not for other data'],
            ['hidden_column_count_mismatch', [], 'not for other data'],
            ['constraints_failed', ['missing:JOIN', 'missing:GROUP BY', 'forbidden:LIMIT'],
                'The query must use: JOIN, GROUP BY. The query must not use: LIMIT.'],
            ['forbidden_sql:ATTACH', [], 'not allowed in an answer: ATTACH.'],
            ['dbtests_caught:1/3;invalid:0', [], 'Your tests catch 1 of 3 wrong schemas.'],
            ['dbtests_caught:3/3;invalid:2', [], 'do not count: 2.'],
            ['dbtests_syntax:check', [], '-- check:'],
            ['dbtests_syntax:empty', [], 'There are no tests.'],
            ['dbtests_syntax:rows', [], 'JSON list of rows'],
            ['grants_privileges:GRANT ALL ON t TO ana', [], ': GRANT ALL ON t TO ana'],
            ['grants_empty:', [], 'at least one GRANT'],
            ['too_many_steps', [], 'too many statements'],
            ['ra_error:unknownrel: pupils', [], 'Unknown relation: pupils'],
            ['reference_error', [], 'tell your teacher (reference_error)'],
            ['Query timed out after 2s', [], 'longer than 2 s'],
            ['Query used too much memory', [], 'too much memory'],
            ['SQLSTATE[HY000]: General error: 1 near "SELEC": syntax error', [],
                'The database reported an error: near "SELEC": syntax error'],
            ['SQLSTATE[23000]: Integrity constraint violation: 19 FOREIGN KEY constraint failed', [],
                'reported an error: FOREIGN KEY constraint failed'],
            ["ERROR 1146 (42S02): Table 'x' doesn't exist", [], "error: ERROR 1146 (42S02): Table 'x' doesn't exist"],
            ['', [], 'could not be run'],
        ];
    }

    /**
     * Every kind of message becomes a sentence, without the code in it.
     *
     * @dataProvider messages
     * @param string $message
     * @param array $details
     * @param string $expected
     */
    public function test_text(string $message, array $details, string $expected): void {
        $text = feedback::text(['message' => $message, 'details' => $details]);
        $this->assertStringContainsString($expected, $text);
        $this->assertDoesNotMatchRegularExpression('~\[\[feedback_|_passed|_mismatch|constraints_failed|SQLSTATE|\{\$a~', $text);
    }

    /**
     * The example questions about REVOKE do not accept an answer without it.
     */
    public function test_revoke_questions_need_revoke(): void {
        $this->resetAfterTest();
        // Accounts with privileges on whole tables, enough for these questions.
        verifier::$sqlrunner = function (string $program, string $setup, ?array $steps): array {
            $allowed = [];
            $out = '';
            foreach ($steps as $step) {
                foreach (['grant' => true, 'revoke' => false] as $kind => $value) {
                    foreach ($step[$kind]['privileges'] ?? [] as $privilege) {
                        $allowed[$step[$kind]['account']][$privilege . ' ' . $step[$kind]['table']] = $value;
                    }
                }
                if (isset($step['sql'])) {
                    $pattern = "/AS '(@@dblab-[0-9a-f]+:\\d+)'; (SELECT|INSERT|DELETE)\\b.*?(?:FROM|INTO) (\\w+)/";
                    preg_match($pattern, $step['sql'], $m);
                    $out .= "+---+\n| {$m[1]} |\n+---+\n| NULL |\n+---+\n";
                    $out .= empty($allowed[$step['as']]["{$m[2]} {$m[3]}"]) ? '' : "+---+\n| ok |\n+---+\n| ok |\n+---+\n";
                }
            }
            return ['status' => 'ok', 'stdout' => $out, 'stderr' => ''];
        };
        $found = 0;
        foreach (['bp-3/prava-pristupa.xml', 'en/routines-grants.xml'] as $file) {
            foreach (simplexml_load_file(__DIR__ . '/../examples/' . $file)->question as $question) {
                $reference = trim((string) $question->referencesql);
                if (!str_contains($reference, 'REVOKE')) {
                    continue;
                }
                $found++;
                $cfg = ['gradingmode' => 'grants_state', 'referencesql' => $reference,
                    'customschemasql' => (string) $question->customschemasql,
                    'gradingconfig' => (string) $question->gradingconfig];
                $this->assertTrue(verifier::grade($cfg, $reference)['passed'], $file);
                $this->assertFalse(verifier::grade($cfg, strtok($reference, "\n"))['passed'], $file);
            }
        }
        verifier::$sqlrunner = null;
        $this->assertSame(2, $found);
    }
}
