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
 * Turns the message codes of the verifier into sentences for the student and the teacher.
 *
 * @package    qtype_dblab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class feedback {
    /** @var string[] Codes with a sentence of their own, code => string key. */
    const SENTENCES = [
        'column_count_mismatch' => 'feedback_column_count',
        'column_names_mismatch' => 'feedback_column_names',
        'dbtests_syntax:check' => 'feedback_dbtests_check',
        'dbtests_syntax:empty' => 'feedback_dbtests_empty',
        'dbtests_syntax:rows' => 'feedback_dbtests_rows',
        'hidden_error' => 'feedback_hidden',
        'routine_constant' => 'feedback_routine_constant',
        'row_count_mismatch' => 'feedback_row_count',
        'row_set_mismatch' => 'feedback_row_set',
        'sql_error' => 'feedback_sql_unknown',
        'wrong_result' => 'feedback_nosql_wrong',
    ];

    /** @var string[] Codes of a question that is not set up well: the student cannot do anything about them. */
    const SETUP = ['invalid_model', 'missing_broken', 'missing_calls', 'missing_checks', 'missing_verification_queries',
        'nosql_failed', 'reference_error'];

    /**
     * The sentence for a result which did not pass. Plain text: escape it before it goes into HTML.
     *
     * @param array $result Result of verifier::grade()
     * @return string
     */
    public static function text(array $result): string {
        $message = trim((string) ($result['message'] ?? ''));
        if (isset(self::SENTENCES[$message])) {
            return self::string(self::SENTENCES[$message]);
        }
        if (in_array($message, self::SETUP, true)) {
            return self::string('feedback_setup', $message);
        }
        if ($message === 'constraints_failed') {
            return self::constraints((array) ($result['details'] ?? []));
        }
        if ($message === 'too_many_steps') {
            return self::string('feedback_grants_toomany');
        }
        if (preg_match('~^dbtests_caught:(\d+)/(\d+);invalid:(\d+)$~', $message, $m)) {
            $text = self::string('feedback_dbtests_caught', ['caught' => $m[1], 'total' => $m[2]]);
            return $m[3] === '0' ? $text : $text . ' ' . self::string('feedback_dbtests_invalid', $m[3]);
        }
        if (preg_match('~^nosql_passed:(\d+)/(\d+)$~', $message, $m)) {
            return self::string('feedback_nosql_partial', ['passed' => $m[1], 'total' => $m[2]]);
        }
        if (preg_match('~^[a-z]+_passed:(\d+)/(\d+)$~', $message, $m)) {
            return self::string('feedback_partial', ['passed' => $m[1], 'total' => $m[2]]);
        }
        if (preg_match('~^row_mismatch:(\d+)$~', $message, $m)) {
            return self::string('feedback_row', $m[1]);
        }
        if (preg_match('~^hidden_(?:row|column)_[a-z_]+(?::\d+)?$~', $message)) {
            return self::string('feedback_hidden');
        }
        if (preg_match('~^forbidden_sql:(.+)$~s', $message, $m)) {
            return self::string('feedback_forbidden', $m[1]);
        }
        if (preg_match('~^grants_(syntax|grantoption|object|privileges|account|columns|empty):(.*)$~s', $message, $m)) {
            return trim(self::string('feedback_grants_' . $m[1]) . ' ' . $m[2]);
        }
        if (preg_match('~^ra_error:([a-z]+)(?:: (.*))?$~s', $message, $m)) {
            // The same sentences as in the editor.
            if (get_string_manager()->string_exists('raerr_' . $m[1], 'filter_dblab')) {
                return trim(get_string('raerr_' . $m[1], 'filter_dblab') . ' ' . ($m[2] ?? ''));
            }
        }
        if (preg_match('~^Query timed out after ([\d.]+)s$~', $message, $m)) {
            return self::string('feedback_timeout', $m[1]);
        }
        if ($message === 'Query used too much memory') {
            return self::string('feedback_memory');
        }
        // The message of the database, without the codes of PDO in front of it.
        $error = preg_replace('~^SQLSTATE\[\w+\]:?\s*(?:[^:]+:\s*\d+\s+)?~', '', $message);
        return $error === '' ? self::string('feedback_sql_unknown') : self::string('feedback_sql_error', $error);
    }

    /**
     * The required and forbidden parts of the query which are not as asked.
     *
     * @param array $failures Texts such as missing:GROUP BY and forbidden:LIMIT
     * @return string
     */
    private static function constraints(array $failures): string {
        $found = ['missing' => [], 'forbidden' => []];
        foreach ($failures as $failure) {
            [$kind, $clause] = explode(':', (string) $failure, 2) + ['', ''];
            if (isset($found[$kind]) && $clause !== '') {
                $found[$kind][] = $clause;
            }
        }
        $text = [];
        foreach (array_filter($found) as $kind => $clauses) {
            $text[] = self::string('feedback_clauses_' . $kind, implode(', ', $clauses));
        }
        return implode(' ', $text) ?: self::string('feedback_sql_unknown');
    }

    /**
     * A string of this plugin.
     *
     * @param string $key
     * @param mixed $a
     * @return string
     */
    private static function string(string $key, $a = null): string {
        return get_string($key, 'qtype_dblab', $a);
    }
}
