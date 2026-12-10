<?php

declare(strict_types=1);

namespace Webware\Async\Server;

use Closure;

/**
 * @api
 */
interface ServerAdapterInterface
{
    /**
     * Starts the server and blocks until it stops.
     *
     * @param object $config the TrueAsync\HttpServerConfig
     * @return bool false when the server could not start (bootstrap or bind failure)
     */
    public function start(object $config, Closure $handler): bool;
}
