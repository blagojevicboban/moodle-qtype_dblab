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
 * Server-side isolated SQLite verifier for qtype_dblab.
 *
 * @package    qtype_dblab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_dblab\local;

/**
 * Runs the SQLite jobs of the verifier in an isolated PHP command line process with a time and a memory limit.
 *
 * @package    qtype_dblab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class sqlite_process {
    /** @var float Hard timeout in seconds per job. */
    public const TIMEOUT_SEC = 2.0;

    /**
     * Whether a child process can be started.
     *
     * @return bool
     */
    public static function can_start(): bool {
        return function_exists('proc_open');
    }

    /**
     * The PHP command line program.
     *
     * PHP_BINARY is the command line program only under the command line: under PHP-FPM it is php-fpm, which cannot run a
     * script, and under the Apache module it is empty. So the path of the site administration goes first, then the
     * program in the folder of this PHP.
     *
     * @param string $sapi
     * @param string $binary
     * @param string $bindir
     * @return string
     */
    public static function php_binary(string $sapi = PHP_SAPI, string $binary = PHP_BINARY, string $bindir = PHP_BINDIR): string {
        global $CFG;
        $configured = trim((string) ($CFG->pathtophp ?? ''));
        if ($configured !== '' && @is_executable($configured) && !@is_dir($configured)) {
            return $configured;
        }
        if ($sapi === 'cli' && $binary !== '') {
            return $binary;
        }
        $suffix = DIRECTORY_SEPARATOR === '\\' ? '.exe' : '';
        $version = PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION;
        $folders = array_unique(array_filter([$bindir, $binary !== '' ? dirname($binary) : '']));
        foreach ($folders as $folder) {
            foreach (['php' . $version, 'php'] as $name) {
                $path = $folder . DIRECTORY_SEPARATOR . $name . $suffix;
                if (@is_executable($path)) {
                    return $path;
                }
            }
        }
        return 'php';
    }

    /**
     * Run a job. The result has "unavailable" when the server, not the SQL, is the reason of a failure.
     *
     * @param array $payload Job of sqlite_job::run()
     * @param float $timeoutsec Hard timeout in seconds
     * @return array
     */
    public static function run(array $payload, float $timeoutsec = self::TIMEOUT_SEC): array {
        if (!self::can_start()) {
            if (get_config('qtype_dblab', 'allowinprocess')) {
                // As in the child process: the values come back as decoded JSON.
                return json_decode((string) json_encode(sqlite_job::run($payload)), true)
                    ?? ['ok' => false, 'error' => 'Invalid verifier output'];
            }
            return self::unavailable('proc_open is disabled');
        }
        $worker = dirname(__DIR__, 2) . '/cli/worker.php';
        $spec = [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ];
        $proc = @proc_open([self::php_binary(), '-d', 'memory_limit=64M', $worker], $spec, $pipes);
        if (!is_resource($proc)) {
            return self::unavailable('Failed to start SQLite verifier worker process');
        }

        // A program which ends at once closes the pipe, so a failed write is no news: its output tells what happened.
        @fwrite($pipes[0], json_encode($payload));
        @fclose($pipes[0]);
        stream_set_blocking($pipes[1], false);
        stream_set_blocking($pipes[2], false);

        $stdout = '';
        $stderr = '';
        $deadline = microtime(true) + $timeoutsec;
        $timedout = false;

        while (true) {
            $stdout .= (string) stream_get_contents($pipes[1]);
            $stderr .= (string) stream_get_contents($pipes[2]);
            $status = proc_get_status($proc);
            if (!$status['running']) {
                break;
            }
            if (microtime(true) >= $deadline) {
                $timedout = true;
                proc_terminate($proc, 9);
                break;
            }
            usleep(10000);
        }

        $stdout .= (string) stream_get_contents($pipes[1]);
        $stderr .= (string) stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        proc_close($proc);

        if ($timedout) {
            return ['ok' => false, 'error' => 'Query timed out after ' . $timeoutsec . 's', 'timeout' => true];
        }
        return self::decode($stdout, $stderr);
    }

    /**
     * The result which the worker printed.
     *
     * @param string $stdout
     * @param string $stderr
     * @return array
     */
    public static function decode(string $stdout, string $stderr): array {
        $decoded = json_decode(trim($stdout), true);
        if (is_array($decoded)) {
            return $decoded;
        }
        $output = trim($stderr) !== '' ? trim($stderr) : trim($stdout);
        if (strpos($output, 'Allowed memory size') !== false) {
            // The memory limit is a limit for the query, like the time.
            return ['ok' => false, 'error' => 'Query used too much memory'];
        }
        // No answer of the worker at all: the program is not the PHP command line, or it cannot read the plugin.
        return self::unavailable($output !== '' ? \core_text::substr($output, 0, 300) : 'Invalid verifier output');
    }

    /**
     * A failure of the server.
     *
     * @param string $error
     * @return array
     */
    private static function unavailable(string $error): array {
        return ['ok' => false, 'error' => $error, 'unavailable' => true];
    }
}
