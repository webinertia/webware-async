<?php

declare(strict_types=1);

namespace Webware\Async\Server;

use Async\Signal;
use Closure;
use Override;
use Throwable;
use TrueAsync\HttpServer;
use TrueAsync\HttpServerConfig;
use TrueAsync\StaticHandler;
use Webware\Async\Event\ServerStartEvent;
use Webware\Async\Event\ServerStoppedEvent;
use Webware\Async\EventDispatch;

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
    public function __construct(
        private EventDispatch $events = new EventDispatch(),
    ) {}

    /**
     * @param list<StaticHandler> $staticHandlers
     */
    #[Override]
    public function start(HttpServerConfig $config, Closure $handler, array $staticHandlers = []): bool
    {
        $server = new HttpServer($config);
        foreach ($staticHandlers as $staticHandler) {
            $server->addStaticHandler($staticHandler);
        }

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

        $this->events->dispatch(new ServerStartEvent($config));
        $started = $server->start();
        $this->events->dispatch(new ServerStoppedEvent($started));

        return $started;
    }
}
