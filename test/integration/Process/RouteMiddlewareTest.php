<?php

declare(strict_types=1);

namespace WebwareTestIntegration\Async\Process;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Webware\Async\Http\RequestDispatcher;
use WebwareTestIntegration\Async\ServerProcess;

use function extension_loaded;

use const PHP_BINARY;

/**
 * Routed middleware, route parameters and the matched route, which is how a Mezzio application actually runs.
 */
#[CoversClass(RequestDispatcher::class)]
final class RouteMiddlewareTest extends TestCase
{
    private ServerProcess $server;

    #[Test]
    public function aMiddlewareCanEndTheChainBeforeTheHandler(): void
    {
        $this->start();

        $denied = $this->server->request('/guarded');

        static::assertSame(401, $denied['status']);
        static::assertSame(['error' => 'unauthorized'], $denied['json']);

        $allowed = $this->server->request('/guarded', headers: "X-Token: let-me-in\r\n");

        static::assertSame(200, $allowed['status']);
        static::assertSame(
            [],
            $allowed['json']['stamps'] ?? null,
            'The guard must be the only middleware on this route.',
        );
        static::assertSame('let-me-in', $allowed['json']['token'] ?? null);
    }

    #[Test]
    public function aParameterThatDoesNotMatchItsConstraintIsNotFound(): void
    {
        $this->start();

        static::assertSame(404, $this->server->request('/user/not-a-number')['status']);
    }

    #[Test]
    public function aRouteChainRunsInOrderBeforeTheHandler(): void
    {
        $this->start();

        $response = $this->server->request('/stamped');

        static::assertSame(200, $response['status']);
        static::assertSame(['first', 'second'], $response['json']['stamps'] ?? null);
    }

    #[Test]
    public function aRouteParameterReachesTheHandler(): void
    {
        $this->start();

        $response = $this->server->request('/user/42');

        static::assertSame(200, $response['status']);
        static::assertSame('42', $response['json']['id'] ?? null);
        static::assertSame('user', $response['json']['route'] ?? null);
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
                '--workers=1',
            ],
            __DIR__ . '/../fixtures/skeleton',
        );
        $this->server->waitUntilListening();
    }
}
