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
 * GRANT and REVOKE statements of a student as steps of the CodeLab runner (practice accounts).
 *
 * The session user of the runner cannot grant, so the statements are not run: they are read here and sent as
 * {grant: {...}} and {revoke: {...}} steps, from which the runner builds the real statements itself.
 *
 * @package    qtype_dblab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_dblab\local;

/**
 * Reads GRANT and REVOKE statements of MariaDB.
 *
 * @package    qtype_dblab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class grants {
    /**
     * Read a script of GRANT and REVOKE statements.
     *
     * Supported: GRANT/REVOKE privileges (also with columns, SELECT (a, b)) ON a table, a procedure, a function or
     * the whole database (*, *.*, db.*) TO/FROM one or more accounts. Not supported: ALL PRIVILEGES, roles, WITH GRANT
     * OPTION and anything but GRANT and REVOKE.
     *
     * @param string $script
     * @return array {steps: array} or {error: string} (a code, then the text of the statement after a colon)
     */
    public static function parse(string $script): array {
        $script = preg_replace(['~/\*.*?\*/~s', '~--[^\n]*~', '~#[^\n]*~'], ' ', $script);
        $steps = [];
        foreach (explode(';', $script) as $statement) {
            $statement = trim(preg_replace('~\s+~', ' ', $statement));
            if ($statement === '') {
                continue;
            }
            $parsed = self::statement($statement);
            if (isset($parsed['error'])) {
                return ['error' => $parsed['error'] . ':' . $statement];
            }
            array_push($steps, ...$parsed['steps']);
        }
        return $steps ? ['steps' => $steps] : ['error' => 'empty:'];
    }

    /**
     * One statement.
     *
     * @param string $statement
     * @return array
     */
    private static function statement(string $statement): array {
        $pattern = '~^(GRANT|REVOKE) (.+?) ON (?:(TABLE|PROCEDURE|FUNCTION) )?(.+?) (?:TO|FROM) (.+)$~i';
        if (!preg_match($pattern, $statement, $m)) {
            return ['error' => 'syntax'];
        }
        if (preg_match('~\bWITH GRANT OPTION$~i', $m[5])) {
            return ['error' => 'grantoption'];
        }
        $kind = strtolower($m[1]);
        $type = strtolower($m[3]);
        $object = self::object($m[4]);
        if ($object === null) {
            return ['error' => 'object'];
        }
        $groups = self::privileges($m[2]);
        if ($groups === null) {
            return ['error' => 'privileges'];
        }
        $accounts = [];
        foreach (explode(',', $m[5]) as $account) {
            $name = self::account($account);
            if ($name === null) {
                return ['error' => 'account'];
            }
            $accounts[] = $name;
        }
        $steps = [];
        foreach ($accounts as $account) {
            foreach ($groups as $group) {
                $spec = ['account' => $account, 'privileges' => $group['privileges']];
                if ($object !== '*') {
                    $spec[$type === '' ? 'table' : $type] = $object;
                }
                if ($group['columns']) {
                    if ($object === '*' || ($type !== '' && $type !== 'table')) {
                        return ['error' => 'columns'];
                    }
                    $spec['columns'] = $group['columns'];
                }
                $steps[] = [$kind => $spec];
            }
        }
        return ['steps' => $steps];
    }

    /**
     * The object of a statement: a name, or * for the whole database.
     *
     * @param string $text
     * @return string|null
     */
    private static function object(string $text): ?string {
        $text = trim($text);
        if ($text === '*' || $text === '*.*' || preg_match('~^[\x60"]?\w+[\x60"]?\.\*$~', $text)) {
            return '*';
        }
        // A name of a table, with the database before it which is ignored (the runner uses the session's database).
        if (preg_match('~^(?:[\x60"]?\w+[\x60"]?\.)?[\x60"]?([A-Za-z_]\w*)[\x60"]?$~', $text, $m)) {
            return $m[1];
        }
        return null;
    }

    /**
     * The privileges, each with its columns, grouped so that privileges with the same columns go together.
     *
     * @param string $text
     * @return array|null list of {privileges: string[], columns: string[]}, null when something is not a privilege
     */
    private static function privileges(string $text): ?array {
        $parts = preg_split('~,(?![^(]*\))~', $text);
        $groups = [];
        foreach ($parts as $part) {
            if (!preg_match('~^\s*([A-Za-z ]+?)\s*(?:\(([^)]*)\))?\s*$~', $part, $m)) {
                return null;
            }
            $privilege = strtoupper(trim($m[1]));
            if ($privilege === '' || str_starts_with($privilege, 'ALL')) {
                return null;
            }
            $columns = [];
            if (isset($m[2]) && $m[2] !== '') {
                foreach (explode(',', $m[2]) as $column) {
                    $column = trim($column, " \x60\"");
                    if (!preg_match('~^[A-Za-z_]\w*$~', $column)) {
                        return null;
                    }
                    $columns[] = $column;
                }
            }
            $key = implode(',', $columns);
            $groups[$key]['columns'] = $columns;
            $groups[$key]['privileges'][] = $privilege;
        }
        return array_values($groups);
    }

    /**
     * The name of an account: ana, 'ana', 'ana'@'localhost'.
     *
     * @param string $text
     * @return string|null
     */
    private static function account(string $text): ?string {
        if (!preg_match('~^\s*[\'"\x60]?([A-Za-z_]\w*)[\'"\x60]?\s*(?:@\s*[\'"\x60]?[\w.%]+[\'"\x60]?)?\s*$~', $text, $m)) {
            return null;
        }
        return strtolower($m[1]);
    }
}
