<?php

declare(strict_types=1);

namespace WebwareTestIntegration\Async\Process;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Webware\Async\Config\StaticHandlerOptions;
use Webware\Async\Config\StaticMountConfigurator;
use Webware\Async\Server\TrueAsyncServerAdapter;
use WebwareTestIntegration\Async\ServerProcess;

use function extension_loaded;
use function implode;

use const PHP_BINARY;

/**
 * The extension serves the mounted files itself, one worker or many.
 */
#[CoversClass(StaticMountConfigurator::class)]
#[CoversClass(StaticHandlerOptions::class)]
#[CoversClass(TrueAsyncServerAdapter::class)]
final class StaticFilesTest extends TestCase
{
    private ServerProcess $server;

    /**
     * @return iterable<string, array{int}>
     */
    public static function workerCounts(): iterable
    {
        yield 'one worker' => [1];
        yield 'a pool of two' => [2];
    }

    #[Test]
    #[DataProvider('workerCounts')]
    public function refusesDotfilesAndFallsThroughForAMissingFile(int $workers): void
    {
        $this->start($workers);

        $dotfile = $this->server->request('/assets/.secret');
        static::assertNotSame(200, $dotfile['status']);
        static::assertStringNotContainsString('hidden', $dotfile['body']);

        static::assertSame(404, $this->server->request('/assets/missing.css')['status']);
        static::assertSame(200, $this->server->request('/ping')['status']);
        static::assertSame(0, $this->server->stop());
    }

    #[Test]
    #[DataProvider('workerCounts')]
    public function servesAMountedFileWithItsContentType(int $workers): void
    {
        $this->start($workers);

        $response = $this->server->request('/assets/app.css');

        static::assertSame(200, $response['status']);
        static::assertSame("body { color: #123456; }\n", $response['body']);
        static::assertStringContainsStringIgnoringCase('content-type: text/css', implode("\n", $response['headers']));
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
