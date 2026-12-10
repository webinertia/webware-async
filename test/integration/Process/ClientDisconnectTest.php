<?php

declare(strict_types=1);

namespace WebwareTestIntegration\Async\Process;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use TrueAsync\HttpException;
use Webware\Async\Http\ClientDisconnectErrorHandler;
use Webware\Async\Http\ClientDisconnectHandler;
use WebwareTestIntegration\Async\ServerProcess;

use function explode;
use function extension_loaded;
use function fclose;
use function file_get_contents;
use function fsockopen;
use function fwrite;
use function is_file;
use function is_resource;
use function json_decode;
use function sys_get_temp_dir;
use function trim;
use function unlink;
use function usleep;

use const PHP_BINARY;

/**
 * A client that walks away must not look like an application error, and a real error must still be reported.
 */
#[CoversClass(ClientDisconnectErrorHandler::class)]
#[CoversClass(ClientDisconnectHandler::class)]
final class ClientDisconnectTest extends TestCase
{
    private ServerProcess $server;

    private string $errorLog;

    #[Test]
    public function aClientDisconnectIsNotReportedToErrorListeners(): void
    {
        $this->start();

        $this->abortSlowRequest();
        usleep(1_500_000);

        static::assertFalse(
            is_file($this->errorLog),
            'A client disconnect must not reach the application error listeners.',
        );

        static::assertSame(500, $this->server->request('/throws')['status']);
        static::assertSame(
            [['error' => RuntimeException::class, 'code' => 0, 'path' => '/throws', 'status' => 500]],
            $this->reportedErrors(),
            'An application error must still be reported once, unchanged.',
        );

        static::assertSame(200, $this->server->request('/ping')['status']);
    }

    #[Test]
    public function withoutTheDecoratorTheDisconnectIsReported(): void
    {
        $this->start(
            extra: ['ASYNC_WITHOUT_DISCONNECT_HANDLER' => '1'],
        );

        $this->abortSlowRequest();
        usleep(1_500_000);

        $reported = $this->reportedErrors();

        static::assertCount(1, $reported);
        static::assertSame(499, $reported[0]['code'] ?? null);
        static::assertSame(HttpException::class, $reported[0]['error'] ?? null);
    }

    protected function setUp(): void
    {
        if (! extension_loaded('true_async_server')) {
            static::markTestSkipped('The true_async_server extension is required for the integration suite.');
        }

        $this->server   = new ServerProcess();
        $this->errorLog = sys_get_temp_dir() . "/webware-async-errors-{$this->server->port}.log";
    }

    protected function tearDown(): void
    {
        $this->server->kill();

        if (is_file($this->errorLog)) {
            unlink($this->errorLog);
        }
    }

    private function abortSlowRequest(): void
    {
        $socket = fsockopen('127.0.0.1', $this->server->port);
        static::assertTrue(is_resource($socket), 'The probe socket must connect.');

        fwrite($socket, data: "GET /slow HTTP/1.1\r\nHost: 127.0.0.1\r\n\r\n");
        usleep(300_000);
        fclose($socket);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function reportedErrors(): array
    {
        if (! is_file($this->errorLog)) {
            return [];
        }

        $errors = [];
        foreach (explode("\n", trim((string) file_get_contents($this->errorLog))) as $line) {
            if ('' === $line) {
                continue;
            }

            /** @var array<string, mixed> $decoded */
            $decoded  = json_decode($line, associative: true) ?? [];
            $errors[] = $decoded;
        }

        return $errors;
    }

    /**
     * @param array<string, string> $extra
     * @throws \RuntimeException
     */
    private function start(array $extra = []): void
    {
        $this->server->start(
            [
                PHP_BINARY,
                __DIR__ . '/../fixtures/Mezzio/async.php',
                'async:start',
                "--port={$this->server->port}",
                '--workers=1',
            ],
            __DIR__ . '/../fixtures/skeleton',
            ['ASYNC_ERROR_LOG' => $this->errorLog] + $extra,
        );
        $this->server->waitUntilListening();
    }
}
