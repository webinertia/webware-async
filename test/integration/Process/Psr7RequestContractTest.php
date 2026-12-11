<?php

declare(strict_types=1);

namespace WebwareTestIntegration\Async\Process;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psl\Type;
use Webware\Async\Http\RequestFactory;
use WebwareTestIntegration\Async\ServerProcess;

use function extension_loaded;

use const PHP_BINARY;

/**
 * What the application receives for a wire request, checked against a real server.
 *
 * The bridge takes the extension's own request object, which cannot be constructed without the running extension, so the
 * contract is proven here, where both sides are real.
 */
#[CoversClass(RequestFactory::class)]
final class Psr7RequestContractTest extends TestCase
{
    private const string BOUNDARY = 'webware-async-fixture-boundary';

    private ServerProcess $server;

    #[Test]
    public function aRequestCarriesItsQueryCookiesBodyAndUploads(): void
    {
        $this->start();

        $response = $this->server->request(
            '/describe?tag=a&other=b',
            'POST',
            $this->multipartBody(),
            'Content-Type: multipart/form-data; boundary='
                . self::BOUNDARY
                . "\r\n"
                . "Cookie: session=abc123; theme=dark\r\n",
        );

        static::assertSame(200, $response['status']);

        $description = Type\shape([
            'method'        => Type\string(),
            'scheme'        => Type\string(),
            'path'          => Type\string(),
            'query'         => Type\dict(Type\string(), Type\string()),
            'cookies'       => Type\dict(Type\string(), Type\string()),
            'parsed'        => Type\shape(['title' => Type\string()], allowUnknownFields: true),
            'files'         => Type\dict(Type\string(), Type\dict(Type\string(), Type\mixed())),
            'remote_addr'   => Type\string(),
            'remote_port'   => Type\int(),
            'forwarded_for' => Type\string(),
        ], allowUnknownFields: true)->assert($response['json']);

        static::assertSame('POST', $description['method']);
        static::assertSame('http', $description['scheme']);
        static::assertSame('/describe', $description['path']);
        static::assertSame(['tag' => 'a', 'other' => 'b'], $description['query']);
        static::assertSame(['session' => 'abc123', 'theme' => 'dark'], $description['cookies']);
        static::assertSame('hello', $description['parsed']['title']);

        static::assertSame('note.txt', $description['files']['upload']['name'] ?? null);
        static::assertSame('text/plain', $description['files']['upload']['type'] ?? null);
        static::assertSame('file contents', $description['files']['upload']['body'] ?? null);

        static::assertSame('127.0.0.1', $description['remote_addr']);
        static::assertGreaterThan(0, $description['remote_port']);
    }

    #[Test]
    public function forwardedHeadersArePassedThroughAndNotInterpreted(): void
    {
        $this->start();

        $response = $this->server->request('/describe', headers: "X-Forwarded-For: 203.0.113.9\r\n");

        $description = Type\shape([
            'remote_addr'   => Type\string(),
            'forwarded_for' => Type\string(),
        ], allowUnknownFields: true)->assert($response['json']);

        static::assertSame('127.0.0.1', $description['remote_addr']);
        static::assertSame('203.0.113.9', $description['forwarded_for']);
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

    private function multipartBody(): string
    {
        return (
            '--'
                . self::BOUNDARY
                . "\r\n"
                . "Content-Disposition: form-data; name=\"title\"\r\n\r\n"
                . "hello\r\n"
                . '--'
                . self::BOUNDARY
                . "\r\n"
                . "Content-Disposition: form-data; name=\"upload\"; filename=\"note.txt\"\r\n"
                . "Content-Type: text/plain\r\n\r\n"
                . "file contents\r\n"
                . '--'
                . self::BOUNDARY
                . "--\r\n"
        );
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
