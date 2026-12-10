<?php

declare(strict_types=1);

namespace WebwareTestIntegration\Async\Process;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Webware\Async\Server\TrueAsyncServerAdapter;
use WebwareTestIntegration\Async\ServerProcess;

use function extension_loaded;
use function fclose;
use function fsockopen;
use function fwrite;
use function is_resource;
use function stream_get_contents;
use function usleep;

use const PHP_BINARY;

/**
 * The three stop signals, and a request that is already running when the signal arrives.
 */
#[CoversClass(TrueAsyncServerAdapter::class)]
final class SignalTest extends TestCase
{
    private ServerProcess $server;

    #[Test]
    public function anInFlightRequestIsAnsweredAtAPool(): void
    {
        $this->start(
            workers: 2,
        );

        static::assertStringContainsString('"slow":true', $this->slowRequestWhileStopping(ServerProcess::SIGINT));
    }

    #[Test]
    public function anInFlightRequestIsAnsweredAtOneWorker(): void
    {
        $this->start(
            workers: 1,
        );

        static::assertStringContainsString('"slow":true', $this->slowRequestWhileStopping(ServerProcess::SIGTERM));
    }

    #[Test]
    public function sigintStopsTheServer(): void
    {
        $this->start(
            workers: 1,
        );

        $this->server->signal(ServerProcess::SIGINT);

        static::assertSame(0, $this->server->waitForExit());
    }

    #[Test]
    public function sigquitStopsTheServer(): void
    {
        $this->start(
            workers: 1,
        );

        $this->server->signal(ServerProcess::SIGQUIT);

        static::assertSame(0, $this->server->waitForExit());
    }

    protected function setUp(): void
    {
        if (! extension_loaded('true_async_server')) {
            static::markTestSkipped('The true_async_server extension is required for the integration suite.');
        }

        $this->server = new ServerProcess();
    }

    protected function tearDown(): void
    {
        $this->server->kill();
    }

    /**
     * Starts a slow request, signals the server while the handler is still working, then reads the response.
     *
     * @throws \RuntimeException
     */
    private function slowRequestWhileStopping(int $signal): string
    {
        $socket = fsockopen('127.0.0.1', $this->server->port);
        static::assertTrue(is_resource($socket), 'The probe socket must connect.');

        fwrite($socket, data: "GET /slow HTTP/1.1\r\nHost: 127.0.0.1\r\nConnection: close\r\n\r\n");
        usleep(300_000);

        $this->server->signal($signal);
        $response = (string) stream_get_contents($socket);
        fclose($socket);

        static::assertStringContainsString('200 OK', $response);
        static::assertSame(0, $this->server->waitForExit());

        return $response;
    }

    private function start(int $workers): void
    {
        $this->server->start(
            [
                PHP_BINARY,
                __DIR__ . '/../fixtures/Mezzio/async.php',
                'async:start',
                "--port={$this->server->port}",
                "--workers={$workers}",
            ],
            __DIR__ . '/../fixtures/skeleton',
        );
        $this->server->waitUntilListening();
    }
}
