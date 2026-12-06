<?php

declare(strict_types=1);

namespace WebwareTestIntegration\Async;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Webware\Async\Http\PsrRequestFactory;
use Webware\Async\Http\PsrResponseEmitter;
use Webware\Async\Runtime\AsyncServerInitializer;

use function extension_loaded;
use function file_get_contents;
use function fsockopen;
use function is_resource;
use function proc_close;
use function proc_get_status;
use function proc_open;
use function proc_terminate;
use function random_int;
use function restore_error_handler;
use function set_error_handler;
use function sprintf;
use function stream_context_create;
use function strtolower;
use function usleep;

use const PHP_BINARY;

#[CoversClass(AsyncServerInitializer::class)]
#[CoversClass(PsrRequestFactory::class)]
#[CoversClass(PsrResponseEmitter::class)]
final class ServerSmokeTest extends TestCase
{
    #[Test]
    public function servesAPsr7ResponseFromTheTrueAsyncServer(): void
    {
        if (! extension_loaded('true_async_server')) {
            self::markTestSkipped('The true_async_server extension is not loaded.');
        }

        $port = random_int(
            min: 19_000,
            max: 19_999,
        );
        $process = proc_open(
            [PHP_BINARY, __DIR__ . '/fixtures/server.php', (string) $port],
            [
                ['pipe', 'r'],
                ['pipe', 'w'],
                ['pipe', 'w'],
            ],
            $_pipes,
        );

        self::assertIsResource($process);

        try {
            $this->waitForPort($port);

            $context = stream_context_create([
                'http' => [
                    'timeout' => 5,
                    'header'  => "Cookie: session=abc\r\n",
                ],
            ]);

            $body = file_get_contents(
                filename        : sprintf('http://127.0.0.1:%d/hello?x=1', $port),
                use_include_path: false,
                context         : $context,
            );

            self::assertSame('path=/hello query=x=1 cookie=abc', $body);

            $hasTestHeader = false;
            foreach ($http_response_header ?? [] as $header) {
                if (strtolower($header) !== 'x-test: true') {
                    continue;
                }

                $hasTestHeader = true;
                break;
            }

            self::assertTrue($hasTestHeader);
        } finally {
            proc_terminate(
                process: $process,
            );

            if (proc_get_status($process)['running']) {
                proc_terminate(
                    process: $process,
                    signal : 9,
                );
            }

            proc_close($process);
        }
    }

    private function connect(int $port): mixed
    {
        set_error_handler(static fn(): bool => true);

        try {
            return fsockopen(
                hostname     : '127.0.0.1',
                port         : $port,
                error_code   : $_errorCode,
                error_message: $_errorMessage,
                timeout      : 0.1,
            );
        } finally {
            restore_error_handler();
        }
    }

    private function waitForPort(int $port): void
    {
        for ($attempt = 0; $attempt < 100; $attempt++) {
            $socket = $this->connect($port);

            if (is_resource($socket)) {
                return;
            }

            usleep(
                microseconds: 100_000,
            );
        }

        throw new RuntimeException(sprintf(
            'The test server did not start on port %d.',
            $port,
        ));
    }
}
