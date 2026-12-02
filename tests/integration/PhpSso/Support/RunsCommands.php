<?php

declare(strict_types=1);

namespace Tests\integration\PhpSso\Support;

/** Runs the scripts in `bin/` as a person would, against a database file and a key folder that exist only for the test. */
trait RunsCommands
{
    /**
     * @param list<string> $arguments
     * @return array{code: int, out: string, err: string}
     */
    private function runScript(string $script, array $arguments, string $database, string $keys): array
    {
        $command = [PHP_BINARY, dirname(__DIR__, 4) . '/bin/' . $script, ...$arguments];
        $process = proc_open($command, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, dirname(__DIR__, 4), [
            'SSO_DB_PATH' => $database, 'SSO_KEYS_DIR' => $keys, 'USER' => 'tester', 'PATH' => (string) getenv('PATH'),
        ]);
        assert(is_resource($process));
        $out = (string) stream_get_contents($pipes[1]);
        $err = (string) stream_get_contents($pipes[2]);

        return ['code' => proc_close($process), 'out' => $out, 'err' => $err];
    }
}
