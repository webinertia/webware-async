<?php

declare(strict_types=1);

namespace WebwareTestIntegration\Async\Process;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Webware\Async\Http\RequestDispatcher;
use Webware\Async\Http\RequestFactory;
use WebwareTestIntegration\Async\ServerProcess;

use function count;
use function explode;
use function extension_loaded;
use function fclose;
use function fsockopen;
use function fwrite;
use function is_resource;
use function json_decode;
use function range;
use function stream_get_contents;

use const PHP_BINARY;

/**
 * Overlapping requests must not share request state: each answer has to carry the request it was asked.
 */
#[CoversClass(RequestDispatcher::class)]
#[CoversClass(RequestFactory::class)]
final class ConcurrencyTest extends TestCase
{
    private const int REQUESTS = 16;

    private ServerProcess $server;

    #[Test]
    public function overlappingRequestsKeepTheirOwnRequest(): void
    {
        $this->start();

        /** @var array<int, resource> $sockets */
        $sockets = [];
        foreach (range(
            start: 1,
            end  : self::REQUESTS,
        ) as $token) {
            $socket = fsockopen('127.0.0.1', $this->server->port);
            static::assertTrue(is_resource($socket), 'The probe socket must connect.');

            fwrite(
                $socket,
                data: "GET /echo?token={$token} HTTP/1.1\r\nHost: 127.0.0.1\r\nConnection: close\r\n\r\n",
            );

            $sockets[$token] = $socket;
        }

        $workers = [];
        foreach ($sockets as $token => $socket) {
            $raw = (string) stream_get_contents($socket);
            fclose($socket);

            /** @var array<string, mixed> $body */
            $body = json_decode(
                explode(
                    separator: "\r\n\r\n",
                    string   : $raw,
                    limit    : 2,
                )[1] ?? '',
                associative: true,
            ) ?? [];

            static::assertSame(
                (string) $token,
                (string) ($body['token'] ?? ''),
                'A request was answered under another request\'s token.',
            );
            static::assertSame('/echo', $body['path'] ?? null);

            $workers[(string) ($body['worker'] ?? '')] = true;
        }

        static::assertGreaterThanOrEqual(2, count($workers), 'A pool must answer from more than one worker.');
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

    private function start(): void
    {
        $this->server->start(
            [
                PHP_BINARY,
                __DIR__ . '/../fixtures/Mezzio/async.php',
                'async:start',
                "--port={$this->server->port}",
                '--workers=2',
            ],
            __DIR__ . '/../fixtures/skeleton',
        );
        $this->server->waitUntilListening();
    }
}
