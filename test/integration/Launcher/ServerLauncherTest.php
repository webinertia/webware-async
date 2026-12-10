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

use function extension_loaded;
use function fclose;
use function file_get_contents;
use function fsockopen;
use function implode;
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
use function strlen;
use function usleep;

use const PHP_BINARY;

#[CoversClass(ServerLauncher::class)]
#[CoversClass(TrueAsyncServerAdapter::class)]
#[CoversClass(RequestDispatcher::class)]
#[CoversClass(RequestFactory::class)]
#[CoversClass(ResponseEmitter::class)]
final class ServerLauncherTest extends TestCase
{
    private const int SIGTERM = 15;

    /** @var resource|null */
    private mixed $process = null;

    private int $port = 0;

    #[Test]
    public function aBodyAboveTheThresholdIsStreamedInFull(): void
    {
        $this->start(
            workers: 1,
        );
        $this->waitUntilListening();

        $response = $this->request('/big');

        static::assertSame(200, $response['status']);
        static::assertSame(5000, strlen($response['body']));

        $this->assertStopsGracefully();
    }

    #[Test]
    public function aBootstrapFailureStopsTheServerWithAFailureExitCode(): void
    {
        $this->start(
            workers  : 2,
            container: __DIR__ . '/does-not-exist.php',
        );

        static::assertNotSame(0, $this->waitForExit());
    }

    #[Test]
    public function aPoolOfWorkersEachBuildTheirOwnApplication(): void
    {
        $this->start(
            workers: 2,
        );
        $this->waitUntilListening();

        $response = $this->request('/hello');

        static::assertSame(200, $response['status']);
        static::assertSame('GET', $response['json']['method']);

        $this->assertStopsGracefully();
    }

    #[Test]
    public function aSingleWorkerServesAPsr7Application(): void
    {
        $this->start(
            workers: 1,
        );
        $this->waitUntilListening();

        $response = $this->request('/hello?a=1', method: 'POST', content: 'b=2');

        static::assertSame(200, $response['status']);
        static::assertSame('POST', $response['json']['method']);
        static::assertSame(['a' => '1'], $response['json']['query']);
        static::assertSame(['b' => '2'], $response['json']['post']);
        static::assertSame('127.0.0.1', $response['json']['remote']);
        static::assertSame(sprintf('http://127.0.0.1:%d/hello?a=1', $this->port), $response['json']['uri']);

        $this->assertStopsGracefully();
    }

    #[Test]
    public function headRequestsHaveNoBodyAndRedirectsKeepTheirLocation(): void
    {
        $this->start(
            workers: 1,
        );
        $this->waitUntilListening();

        $head = $this->request('/hello', method: 'HEAD');
        static::assertSame('', $head['body']);

        $redirect = $this->request('/redirect');
        static::assertSame(302, $redirect['status']);
        static::assertStringContainsStringIgnoringCase('Location: /hello', implode("\n", $redirect['headers']));

        $this->assertStopsGracefully();
    }

    protected function setUp(): void
    {
        if (! extension_loaded('true_async_server')) {
            static::fail('The true_async_server extension is required for the integration suite.');
        }

        $this->port = random_int(
            min: 20_000,
            max: 40_000,
        );
    }

    protected function tearDown(): void
    {
        if (is_resource($this->process)) {
            proc_terminate($this->process, self::SIGTERM);
            proc_close($this->process);
        }
    }

    private function assertStopsGracefully(): void
    {
        static::assertIsResource($this->process);
        proc_terminate($this->process, self::SIGTERM);

        static::assertSame(0, $this->waitForExit());
    }

    /**
     * @return array{status: int, body: string, headers: list<string>, json: array<string, mixed>}
     */
    private function request(string $path, string $method = 'GET', ?string $content = null): array
    {
        $headers = 'POST' === $method ? "Content-Type: application/x-www-form-urlencoded\r\n" : '';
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
        static::assertNotSame([], $responseHeaders, 'The server did not answer.');

        preg_match('#HTTP/\S+ (\d+)#', $responseHeaders[0], $matches);

        /** @var array<string, mixed> $json */
        $json = json_decode($body, associative: true) ?? [];

        return ['status' => (int) $matches[1], 'body' => $body, 'headers' => $responseHeaders, 'json' => $json];
    }

    private function start(int $workers, ?string $container = null): void
    {
        $command = [PHP_BINARY, __DIR__ . '/../fixtures/server.php', (string) $this->port, (string) $workers];
        if (null !== $container) {
            $command[] = $container;
        }

        $process = proc_open(
            $command,
            [1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']],
            $pipes,
        );

        static::assertIsResource($process);
        static::assertSame([], $pipes);

        $this->process = $process;
    }

    private function waitForExit(): int
    {
        static::assertIsResource($this->process);

        for ($attempt = 0; $attempt < 150; ++$attempt) {
            $status = proc_get_status($this->process);
            if (! $status['running']) {
                proc_close($this->process);
                $this->process = null;

                return $status['exitcode'];
            }

            usleep(100_000);
        }

        static::fail('The server did not exit.');
    }

    private function waitUntilListening(): void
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

        static::fail('The server did not start listening.');
    }
}
