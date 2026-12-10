<?php

declare(strict_types=1);

namespace Webware\Async\Server;

use Async\Signal;
use Closure;
use InvalidArgumentException;
use Override;
use Throwable;
use TrueAsync\HttpServer;
use TrueAsync\HttpServerConfig;

use function Async\await;
use function Async\signal;
use function Async\spawn;

/**
 * The only class that creates a TrueAsync\HttpServer.
 *
 * SIGTERM, SIGINT and SIGQUIT stop the server gracefully. The extension handles none of them itself.
 */
final readonly class TrueAsyncServerAdapter implements ServerAdapterInterface
{
    /**
     * @throws InvalidArgumentException
     */
    #[Override]
    public function start(object $config, Closure $handler): bool
    {
        if (! $config instanceof HttpServerConfig) {
            throw new InvalidArgumentException('The server config must be a TrueAsync\HttpServerConfig.');
        }

        $server = new HttpServer($config);
        $server->addHttpHandler($handler);

        foreach ([Signal::SIGTERM, Signal::SIGINT, Signal::SIGQUIT] as $signal) {
            spawn(
                /** @throws Throwable */
                static function () use ($server, $signal): void {
                    await(signal($signal));
                    $server->stop();
                },
            );
        }

        return $server->start();
    }
}
