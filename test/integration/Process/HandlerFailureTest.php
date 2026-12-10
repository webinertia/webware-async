<?php

declare(strict_types=1);

namespace WebwareTestIntegration\Async\Process;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Webware\Async\Http\RequestDispatcher;
use WebwareTestIntegration\Async\ServerProcess;

use function extension_loaded;

use const PHP_BINARY;

/**
 * A handler that fails must cost one request, not the server.
 */
#[CoversClass(RequestDispatcher::class)]
final class HandlerFailureTest extends TestCase
{
    private ServerProcess $server;

    #[Test]
    public function aFatalErrorIsAnsweredWith500AtAPool(): void
    {
        $this->start(
            workers: 2,
        );

        $this->assertFailureCostsOneRequest('/fatal');
    }

    #[Test]
    public function aFatalErrorIsAnsweredWith500AtOneWorker(): void
    {
        $this->start(
            workers: 1,
        );

        $this->assertFailureCostsOneRequest('/fatal');
    }

    #[Test]
    public function aThrownExceptionIsAnsweredWith500AtAPool(): void
    {
        $this->start(
            workers: 2,
        );

        $this->assertFailureCostsOneRequest('/throws');
    }

    #[Test]
    public function aThrownExceptionIsAnsweredWith500AtOneWorker(): void
    {
        $this->start(
            workers: 1,
        );

        $this->assertFailureCostsOneRequest('/throws');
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
     * @throws \RuntimeException
     */
    private function assertFailureCostsOneRequest(string $path): void
    {
        static::assertSame(500, $this->server->request($path)['status']);
        static::assertSame(200, $this->server->request('/ping')['status']);
        static::assertSame(0, $this->server->stop());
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
