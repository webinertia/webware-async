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
use function preg_match_all;
use function stream_get_contents;

use const PHP_BINARY;

/**
 * What reaches the client for a PSR-7 response, checked on the wire.
 */
#[CoversClass(ResponseEmitter::class)]
final class Psr7ResponseContractTest extends TestCase
{
    private ServerProcess $server;

    #[Test]
    public function everySetCookieValueArrivesAsItsOwnHeader(): void
    {
        $this->start();

        $raw = $this->rawRequest('/cookies');

        static::assertSame(2, preg_match_all('/^Set-Cookie:/mi', $raw));
        static::assertStringContainsString('first=one; Path=/', $raw);
        static::assertStringContainsString('second=two; Path=/', $raw);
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

    private function rawRequest(string $path): string
    {
        $socket = fsockopen('127.0.0.1', $this->server->port);
        static::assertTrue(is_resource($socket), 'The probe socket must connect.');

        fwrite($socket, data: "GET {$path} HTTP/1.1\r\nHost: 127.0.0.1\r\nConnection: close\r\n\r\n");
        $response = (string) stream_get_contents($socket);
        fclose($socket);

        static::assertNotSame('', $response);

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
