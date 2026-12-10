<?php

declare(strict_types=1);

namespace WebwareTestIntegration\Async\Process;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Webware\Async\Http\ResponseEmitter;
use WebwareTestIntegration\Async\ServerProcess;

use function extension_loaded;
use function fclose;
use function fsockopen;
use function fwrite;
use function is_resource;
use function stream_get_contents;

use const PHP_BINARY;

/**
 * What reaches the wire: bodies that must be empty, and a body that fails while it is being written.
 */
#[CoversClass(ResponseEmitter::class)]
final class ResponseEmitterTest extends TestCase
{
    private ServerProcess $server;

    #[Test]
    public function aBodyThatFailsMidStreamAbortsTheResponse(): void
    {
        $this->start();

        $raw = $this->rawRequest('/broken-stream');

        static::assertStringStartsWith('HTTP/1.1 200', $raw);
        static::assertStringContainsString('Transfer-Encoding: chunked', $raw);
        static::assertStringNotContainsString(
            "0\r\n\r\n",
            $raw,
            'An aborted response must not be terminated as if the body were complete.',
        );

        static::assertSame(
            200,
            $this->server->request('/ping')['status'],
            'The worker must keep serving after a body failed mid-write.',
        );
    }

    #[Test]
    public function statusesThatCarryNoBodyCarryNone(): void
    {
        $this->start();

        foreach ([204, 304] as $status) {
            $response = $this->server->request("/status?code={$status}");

            static::assertSame($status, $response['status']);
            static::assertSame('', $response['body']);
        }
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
     * Reads the raw response, so the test can see whether the body was terminated or cut off.
     */
    private function rawRequest(string $path): string
    {
        $socket = fsockopen('127.0.0.1', $this->server->port);
        static::assertTrue(is_resource($socket), 'The probe socket must connect.');

        fwrite($socket, data: "GET {$path} HTTP/1.1\r\nHost: 127.0.0.1\r\nConnection: close\r\n\r\n");
        $response = (string) stream_get_contents($socket);
        fclose($socket);

        return $response;
    }

    private function start(): void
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
        );
        $this->server->waitUntilListening();
    }
}
