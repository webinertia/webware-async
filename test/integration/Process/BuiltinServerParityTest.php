<?php

declare(strict_types=1);

namespace WebwareTestIntegration\Async\Process;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Webware\Async\Http\RequestDispatcher;
use Webware\Async\Http\RequestFactory;
use WebwareTestIntegration\Async\ServerProcess;

use function extension_loaded;
use function str_replace;
use function stripos;
use function substr;
use function trim;

use const PHP_BINARY;

/**
 * The same fixture application answers the same requests under plain PHP and under the async server.
 *
 * Only responses whose body does not depend on the runtime are compared: no worker id, no peer address.
 */
#[CoversClass(RequestDispatcher::class)]
#[CoversClass(RequestFactory::class)]
final class BuiltinServerParityTest extends TestCase
{
    #[Test]
    public function aFormPostIsTheSameUnderBothRuntimes(): void
    {
        $this->assertSameResponse('POST', '/form', 'name=webware&tags[]=a&tags[]=b', "Cookie: theme=dark\r\n");
    }

    #[Test]
    public function aMethodThatIsNotAllowedIsTheSameUnderBothRuntimes(): void
    {
        $this->assertSameResponse('POST', '/ping', 'a=b', '');
    }

    #[Test]
    public function aNotFoundResponseIsTheSameUnderBothRuntimes(): void
    {
        $this->assertSameResponse('GET', '/missing', null, '');
    }

    #[Test]
    public function aRedirectIsTheSameUnderBothRuntimes(): void
    {
        $this->assertSameResponse('GET', '/redirect', null, '');
    }

    #[Test]
    public function aStatusThatCarriesNoBodyIsTheSameUnderBothRuntimes(): void
    {
        $this->assertSameResponse('GET', '/status?code=204', null, '');
    }

    protected function setUp(): void
    {
        if (! extension_loaded('true_async_server')) {
            static::markTestSkipped('The true_async_server extension is required for the integration suite.');
        }
    }

    /**
     * @throws \RuntimeException
     */
    private function assertSameResponse(string $method, string $path, ?string $body, string $headers): void
    {
        $builtin = new ServerProcess();
        $builtin->start(
            [PHP_BINARY, '-S', "127.0.0.1:{$builtin->port}", __DIR__ . '/../fixtures/Mezzio/server.php'],
            $this->cwd(),
        );

        try {
            $builtin->waitUntilListening();
            $fromBuiltin = $builtin->request($path, $method, $body, $headers);
        } finally {
            $builtin->kill();
        }

        $async = new ServerProcess();
        $async->start(
            [
                PHP_BINARY,
                __DIR__ . '/../fixtures/Mezzio/async.php',
                'async:start',
                "--port={$async->port}",
                '--workers=1',
            ],
            $this->cwd(),
        );

        try {
            $async->waitUntilListening();
            $fromAsync = $async->request($path, $method, $body, $headers);
        } finally {
            $async->kill();
        }

        static::assertSame($fromBuiltin['status'], $fromAsync['status'], 'The status must match plain PHP.');
        static::assertSame(
            str_replace(
                search : (string) $builtin->port,
                replace: '<port>',
                subject: $fromBuiltin['body'],
            ),
            str_replace(
                search : (string) $async->port,
                replace: '<port>',
                subject: $fromAsync['body'],
            ),
            'The body must match plain PHP once the port is normalised.',
        );
        static::assertSame(
            $this->location($fromBuiltin['headers']),
            $this->location($fromAsync['headers']),
            'The Location header must match plain PHP.',
        );
    }

    private function cwd(): string
    {
        return __DIR__ . '/../fixtures/skeleton';
    }

    /**
     * @param list<string> $headers
     */
    private function location(array $headers): ?string
    {
        foreach ($headers as $header) {
            if (
                0 === stripos(
                    haystack: $header,
                    needle  : 'Location:',
                )
            ) {
                return trim(substr(
                    string: $header,
                    offset: 9,
                ));
            }
        }

        return null;
    }
}
