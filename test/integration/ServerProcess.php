<?php

declare(strict_types=1);

namespace WebwareTestIntegration\Async;

use RuntimeException;

use function fclose;
use function file_get_contents;
use function fsockopen;
use function is_resource;
use function json_decode;
use function preg_match;
use function proc_close;
use function proc_get_status;
use function proc_open;
use function proc_terminate;
use function random_int;
use function restore_error_handler;
use function set_error_handler;
use function sprintf;
use function stream_context_create;
use function usleep;

/**
 * A server started as a child process for the integration suite.
 */
final class ServerProcess
{
    private const int SIGTERM = 15;

    public readonly int $port;

    /** @var resource|null */
    private mixed $process = null;

    public function __construct()
    {
        $this->port = random_int(
            min: 20_000,
            max: 40_000,
        );
    }

    public function kill(): void
    {
        if (is_resource($this->process)) {
            proc_terminate($this->process, self::SIGTERM);
            proc_close($this->process);
            $this->process = null;
        }
    }

    /**
     * @return array{status: int, body: string, headers: list<string>, json: array<string, mixed>}
     * @throws RuntimeException
     */
    public function request(string $path, string $method = 'GET', ?string $content = null, string $headers = ''): array
    {
        if ('POST' === $method) {
            $headers .= "Content-Type: application/x-www-form-urlencoded\r\n";
        }

        $context = stream_context_create(['http' => [
            'method'          => $method,
            'header'          => $headers,
            'content'         => $content ?? '',
            'ignore_errors'   => true,
            'follow_location' => 0,
            'timeout'         => 10,
        ]]);

        $body = (string) file_get_contents(sprintf('http://127.0.0.1:%d%s', $this->port, $path), context: $context);

        /** @var list<string> $responseHeaders */
        $responseHeaders = $http_response_header ?? [];
        if ([] === $responseHeaders) {
            throw new RuntimeException('The server did not answer.');
        }

        preg_match('#HTTP/\S+ (\d+)#', $responseHeaders[0], $matches);

        /** @var array<string, mixed> $json */
        $json = json_decode($body, associative: true) ?? [];

        return ['status' => (int) $matches[1], 'body' => $body, 'headers' => $responseHeaders, 'json' => $json];
    }

    /**
     * @param list<string> $command
     * @throws RuntimeException
     */
    public function start(array $command, ?string $cwd = null): void
    {
        $process = proc_open(
            $command,
            [1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']],
            $pipes,
            $cwd,
        );

        if (! is_resource($process)) {
            throw new RuntimeException('The server process could not be started.');
        }

        foreach ($pipes as $pipe) {
            fclose($pipe);
        }

        $this->process = $process;
    }

    /**
     * Sends SIGTERM and returns the exit code.
     *
     * @throws RuntimeException
     */
    public function stop(): int
    {
        if (is_resource($this->process)) {
            proc_terminate($this->process, self::SIGTERM);
        }

        return $this->waitForExit();
    }

    /**
     * @throws RuntimeException
     */
    public function waitForExit(): int
    {
        for ($attempt = 0; $attempt < 150; ++$attempt) {
            if (! is_resource($this->process)) {
                throw new RuntimeException('The server process is not running.');
            }

            $status = proc_get_status($this->process);
            if (! $status['running']) {
                proc_close($this->process);
                $this->process = null;

                return $status['exitcode'];
            }

            usleep(100_000);
        }

        throw new RuntimeException('The server did not exit.');
    }

    /**
     * @throws RuntimeException
     */
    public function waitUntilListening(): void
    {
        set_error_handler(static fn(): bool => true);

        try {
            for ($attempt = 0; $attempt < 100; ++$attempt) {
                $socket = fsockopen('127.0.0.1', $this->port);
                if (false !== $socket) {
                    fclose($socket);

                    return;
                }

                usleep(100_000);
            }
        } finally {
            restore_error_handler();
        }

        throw new RuntimeException('The server did not start listening.');
    }
}
