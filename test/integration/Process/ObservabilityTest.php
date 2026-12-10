<?php

declare(strict_types=1);

namespace WebwareTestIntegration\Async\Process;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Webware\Async\Event\EventDispatch;
use Webware\Async\Event\ResponseSentEvent;
use Webware\Async\Event\ServerStartEvent;
use Webware\Async\Event\WorkerStartedEvent;
use Webware\Async\Http\RequestDispatcher;
use WebwareTestIntegration\Async\ServerProcess;

use function explode;
use function extension_loaded;
use function file_get_contents;
use function file_put_contents;
use function is_file;
use function json_decode;
use function str_contains;
use function sys_get_temp_dir;
use function trim;
use function unlink;

use const JSON_THROW_ON_ERROR;
use const PHP_BINARY;

/**
 * Lifecycle events through webware-event and the native access log, against a real server.
 */
#[CoversClass(EventDispatch::class)]
#[CoversClass(ResponseSentEvent::class)]
#[CoversClass(RequestDispatcher::class)]
final class ObservabilityTest extends TestCase
{
    private ServerProcess $server;

    private string $eventLog;

    private string $accessLog;

    /**
     * @return iterable<string, array{int}>
     */
    public static function workerCounts(): iterable
    {
        yield 'one worker' => [1];
        yield 'a pool of two' => [2];
    }

    #[Test]
    public function aWorkerAnnouncesItselfThroughTheSameListener(): void
    {
        $this->start(1);

        static::assertSame(200, $this->server->request('/ping')['status']);
        static::assertSame(0, $this->server->stop());

        foreach ($this->responses() as $line) {
            static::assertArrayHasKey('worker', $line);
        }
    }

    #[Test]
    #[DataProvider('workerCounts')]
    public function everyResponseIsReportedToAListener(int $workers): void
    {
        $this->start($workers);

        static::assertSame(200, $this->server->request('/ping')['status']);
        static::assertSame(404, $this->server->request('/missing')['status']);
        static::assertSame(0, $this->server->stop());

        $lines = $this->responses();
        static::assertCount(2, $lines);

        static::assertSame('GET', $lines[0]['method']);
        static::assertSame('/ping', $lines[0]['path']);
        static::assertSame(200, $lines[0]['status']);
        static::assertNotSame('', $lines[0]['worker']);
        static::assertGreaterThan(0.0, $lines[0]['elapsed']);

        static::assertSame('/missing', $lines[1]['path']);
        static::assertSame(404, $lines[1]['status']);
    }

    #[Test]
    #[DataProvider('workerCounts')]
    public function theNativeAccessLogRecordsEachRequest(int $workers): void
    {
        $this->start($workers);

        static::assertSame(200, $this->server->request('/ping')['status']);
        static::assertSame(200, $this->server->request('/form', method: 'POST', content: 'a=1')['status']);
        static::assertSame(0, $this->server->stop());

        $contents = (string) file_get_contents($this->accessLog);

        static::assertTrue(str_contains($contents, '/ping'), 'The access log should name the requests.');
        static::assertTrue(
            str_contains($contents, 'http.request.method'),
            'The extension writes OpenTelemetry attributes.',
        );
    }

    #[Test]
    #[DataProvider('workerCounts')]
    public function theServerAnnouncesItsStartAndEachWorkerStart(int $workers): void
    {
        $this->start($workers);
        static::assertSame(200, $this->server->request('/ping')['status']);
        static::assertSame(0, $this->server->stop());

        $events = [];
        foreach ($this->lines($this->eventLog) as $line) {
            $events[] = $line['event'];
        }

        static::assertContains(ServerStartEvent::class, $events);
        static::assertContains(WorkerStartedEvent::class, $events);
    }

    protected function setUp(): void
    {
        if (! extension_loaded('true_async_server')) {
            static::markTestSkipped('The true_async_server extension is required for the integration suite.');
        }

        $this->server    = new ServerProcess();
        $this->eventLog  = sys_get_temp_dir() . "/webware-async-events-{$this->server->port}.jsonl";
        $this->accessLog = sys_get_temp_dir() . "/webware-async-access-{$this->server->port}.log";
        file_put_contents($this->eventLog, data: '');
        file_put_contents($this->accessLog, data: '');
    }

    protected function tearDown(): void
    {
        $this->server->kill();

        foreach ([$this->eventLog, $this->accessLog] as $file) {
            if (! is_file($file)) {
                continue;
            }

            unlink($file);
        }
    }

    /**
     * @return list<array{event: string, method: ?string, path: ?string, status: ?int, worker: ?string, elapsed: ?float, workers: ?int}>
     */
    private function lines(string $file): array
    {
        $lines = [];
        foreach (explode("\n", (string) file_get_contents($file)) as $line) {
            $line = trim($line);
            if ('' === $line) {
                continue;
            }

            /** @var array{event: string, method: ?string, path: ?string, status: ?int, worker: ?string, elapsed: ?float, workers: ?int} $decoded */
            $decoded = json_decode($line, associative: true, flags: JSON_THROW_ON_ERROR);
            $lines[] = $decoded;
        }

        return $lines;
    }

    /**
     * @return list<array{event: string, method: ?string, path: ?string, status: ?int, worker: ?string, elapsed: ?float, workers: ?int}>
     */
    private function responses(): array
    {
        $responses = [];
        foreach ($this->lines($this->eventLog) as $line) {
            if (ResponseSentEvent::class !== $line['event']) {
                continue;
            }

            $responses[] = $line;
        }

        return $responses;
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
            ['ASYNC_EVENT_LOG' => $this->eventLog, 'ASYNC_ACCESS_LOG' => $this->accessLog],
        );
        $this->server->waitUntilListening();
    }
}
