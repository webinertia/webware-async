<?php

declare(strict_types=1);

namespace WebwareTestIntegration\Async\Process;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Webware\Async\Launcher\ServerLauncher;
use WebwareTestIntegration\Async\ServerProcess;

use function count;
use function extension_loaded;
use function file_put_contents;
use function usleep;

use const PHP_BINARY;

/**
 * Hot reload against a real worker pool: a change to a watched file makes every worker rebuild its container.
 */
#[CoversClass(ServerLauncher::class)]
final class HotReloadTest extends TestCase
{
    private const string VERSION_FILE = __DIR__ . '/../fixtures/skeleton/config/version.php';

    private ServerProcess $server;

    #[Test]
    public function aWatchedFileChangeRebuildsEveryWorker(): void
    {
        $this->start();

        static::assertSame('v1', $this->ping()['version'] ?? null);

        $this->writeVersion('v2');

        static::assertGreaterThanOrEqual(
            2,
            $this->awaitVersion('v2'),
            'Every worker of the pool must rebuild its container after a watched file changes.',
        );

        for ($attempt = 0; $attempt < 4; ++$attempt) {
            static::assertSame(
                'v2',
                $this->ping()['version'] ?? null,
                'A worker kept serving the container it built before the reload.',
            );
        }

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
        $this->writeVersion('v1');
    }

    /**
     * Reloading restarts the workers, so they are matched by the version they answer with, not by identity.
     *
     * @return int the number of distinct workers answering with this version
     * @throws \RuntimeException
     */
    private function awaitVersion(string $version): int
    {
        $workers = [];

        for ($attempt = 0; $attempt < 200 && count($workers) < 2; ++$attempt) {
            try {
                $response = $this->ping();
            } catch (RuntimeException) {
                usleep(100_000);

                continue;
            }

            if ($version === ($response['version'] ?? null)) {
                $workers[(string) ($response['worker'] ?? '')] = true;
            }

            usleep(100_000);
        }

        return count($workers);
    }

    /**
     * @param list<string> $arguments
     * @return list<string>
     */
    private function command(array $arguments): array
    {
        return [PHP_BINARY, __DIR__ . '/../fixtures/Mezzio/async.php', ...$arguments];
    }

    /**
     * @return array<string, mixed>
     * @throws \RuntimeException
     */
    private function ping(): array
    {
        return $this->server->request('/ping')['json'];
    }

    private function start(): void
    {
        $this->server->start($this->command([
            'async:start',
            "--port={$this->server->port}",
            '--workers=2',
            '--hot-reload',
        ]), __DIR__ . '/../fixtures/skeleton');
        $this->server->waitUntilListening();
    }

    private function writeVersion(string $version): void
    {
        file_put_contents(self::VERSION_FILE, "<?php\n\ndeclare(strict_types=1);\n\nreturn '{$version}';\n");
    }
}
