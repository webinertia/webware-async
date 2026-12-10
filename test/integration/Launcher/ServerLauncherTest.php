<?php

declare(strict_types=1);

namespace WebwareTestIntegration\Async\Launcher;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Webware\Async\Http\RequestDispatcher;
use Webware\Async\Http\RequestFactory;
use Webware\Async\Http\ResponseEmitter;
use Webware\Async\Launcher\ServerLauncher;
use Webware\Async\Server\TrueAsyncServerAdapter;
use WebwareTestIntegration\Async\ServerProcess;

use function extension_loaded;
use function implode;
use function sprintf;
use function strlen;

use const PHP_BINARY;

#[CoversClass(ServerLauncher::class)]
#[CoversClass(TrueAsyncServerAdapter::class)]
#[CoversClass(RequestDispatcher::class)]
#[CoversClass(RequestFactory::class)]
#[CoversClass(ResponseEmitter::class)]
final class ServerLauncherTest extends TestCase
{
    private ServerProcess $server;

    #[Test]
    public function aBodyAboveTheThresholdIsStreamedInFull(): void
    {
        $this->start(
            workers: 1,
        );

        $response = $this->server->request('/big');

        static::assertSame(200, $response['status']);
        static::assertSame(5000, strlen($response['body']));
        static::assertSame(0, $this->server->stop());
    }

    #[Test]
    public function aBootstrapFailureStopsTheServerWithAFailureExitCode(): void
    {
        $this->server->start([
            ...$this->command(
                workers: 2,
            ),
            __DIR__ . '/does-not-exist.php',
        ]);

        static::assertNotSame(0, $this->server->waitForExit());
    }

    #[Test]
    public function aPoolOfWorkersEachBuildTheirOwnApplication(): void
    {
        $this->start(
            workers: 2,
        );

        $response = $this->server->request('/hello');

        static::assertSame(200, $response['status']);
        static::assertSame('GET', $response['json']['method']);
        static::assertSame(0, $this->server->stop());
    }

    #[Test]
    public function aSingleWorkerServesAPsr7Application(): void
    {
        $this->start(
            workers: 1,
        );

        $response = $this->server->request('/hello?a=1', method: 'POST', content: 'b=2');

        static::assertSame(200, $response['status']);
        static::assertSame('POST', $response['json']['method']);
        static::assertSame(['a' => '1'], $response['json']['query']);
        static::assertSame(['b' => '2'], $response['json']['post']);
        static::assertSame('127.0.0.1', $response['json']['remote']);
        static::assertSame(sprintf('http://127.0.0.1:%d/hello?a=1', $this->server->port), $response['json']['uri']);
        static::assertSame(0, $this->server->stop());
    }

    #[Test]
    public function headRequestsHaveNoBodyAndRedirectsKeepTheirLocation(): void
    {
        $this->start(
            workers: 1,
        );

        static::assertSame('', $this->server->request('/hello', method: 'HEAD')['body']);

        $redirect = $this->server->request('/redirect');
        static::assertSame(302, $redirect['status']);
        static::assertStringContainsStringIgnoringCase('Location: /hello', implode("\n", $redirect['headers']));
        static::assertSame(0, $this->server->stop());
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
     * @return list<string>
     */
    private function command(int $workers): array
    {
        return [PHP_BINARY, __DIR__ . '/../fixtures/server.php', (string) $this->server->port, (string) $workers];
    }

    private function start(int $workers): void
    {
        $this->server->start($this->command($workers));
        $this->server->waitUntilListening();
    }
}
