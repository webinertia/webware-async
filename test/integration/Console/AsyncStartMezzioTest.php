<?php

declare(strict_types=1);

namespace WebwareTestIntegration\Async\Console;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Webware\Async\Bootstrap\SkeletonWorkerBootstrap;
use Webware\Async\Console\AsyncStartCommand;
use Webware\Async\Launcher\ServerLauncher;
use WebwareTestIntegration\Async\ServerProcess;

use function array_unique;
use function count;
use function extension_loaded;

use const PHP_BINARY;

/**
 * Runs `async:start` against real Mezzio applications: the skeleton shape with a routes file, and the Webware shape
 * whose routes are applied by the container and which has no routes file.
 */
#[CoversClass(AsyncStartCommand::class)]
#[CoversClass(SkeletonWorkerBootstrap::class)]
#[CoversClass(ServerLauncher::class)]
final class AsyncStartMezzioTest extends TestCase
{
    private ServerProcess $server;

    /**
     * @return iterable<string, array{string}>
     */
    public static function applications(): iterable
    {
        yield 'skeleton with a routes file' => ['skeleton'];
        yield 'route providers without a routes file' => ['providers'];
    }

    #[Test]
    #[DataProvider('applications')]
    public function everyWorkerOfAPoolBuildsItsOwnApplication(string $application): void
    {
        $this->start($application, workers: 2);

        $workers = [];
        for ($request = 0; $request < 80 && count(array_unique($workers)) < 2; ++$request) {
            $response = $this->server->request('/ping');

            static::assertSame(200, $response['status']);
            static::assertIsString($response['json']['worker']);
            $workers[] = $response['json']['worker'];
        }

        static::assertCount(2, array_unique($workers), 'Both workers should have answered.');
        static::assertSame(0, $this->server->stop());
    }

    #[Test]
    #[DataProvider('applications')]
    public function readsAFormBodyAndCookies(string $application): void
    {
        $this->start($application, workers: 1);

        $response = $this->server->request(
            '/form',
            method: 'POST',
            content: 'name=Ada&role=admin',
            headers: "Cookie: session=abc\r\n",
        );

        static::assertSame(200, $response['status']);
        static::assertSame(['name' => 'Ada', 'role' => 'admin'], $response['json']['post']);
        static::assertSame(['session' => 'abc'], $response['json']['cookies']);
        static::assertSame(0, $this->server->stop());
    }

    #[Test]
    public function rejectsANonNumericWorkerCountWithExitCodeTwo(): void
    {
        $this->server->start(
            [PHP_BINARY, __DIR__ . '/../fixtures/Mezzio/async.php', 'async:start', '--workers=many'],
            __DIR__ . '/../fixtures/skeleton',
        );

        static::assertSame(AsyncStartCommand::EXIT_CONFIGURATION, $this->server->waitForExit());
    }

    #[Test]
    #[DataProvider('applications')]
    public function servesARoutedPageAndTheErrorPagesWithOneWorker(string $application): void
    {
        $this->start($application, workers: 1);

        $ping = $this->server->request('/ping');
        static::assertSame(200, $ping['status']);
        static::assertIsString($ping['json']['worker']);
        static::assertSame('127.0.0.1', $ping['json']['remote']);

        static::assertSame(404, $this->server->request('/missing')['status']);
        static::assertSame(405, $this->server->request('/ping', method: 'POST', content: 'a=1')['status']);
        static::assertSame(302, $this->server->request('/redirect')['status']);
        static::assertSame(0, $this->server->stop());
    }

    protected function setUp(): void
    {
        if (! extension_loaded('true_async_server')) {
            static::fail('The true_async_server extension is required for the integration suite.');
        }

        $this->server = new ServerProcess();
    }

    protected function tearDown(): void
    {
        $this->server->kill();
    }

    private function start(string $application, int $workers): void
    {
        $this->server->start(
            [
                PHP_BINARY,
                __DIR__ . '/../fixtures/Mezzio/async.php',
                'async:start',
                "--port={$this->server->port}",
                "--workers={$workers}",
            ],
            __DIR__ . "/../fixtures/{$application}",
        );
        $this->server->waitUntilListening();
    }
}
