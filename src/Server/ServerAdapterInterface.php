<?php

declare(strict_types=1);

namespace Webware\Async\Server;

use Closure;
use TrueAsync\HttpServerConfig;

/**
 * @api
 */
interface ServerAdapterInterface
{
    /**
     * Starts the server and blocks until it stops.
     *
     * @return bool false when the server could not start (bootstrap or bind failure)
     */
    public function start(HttpServerConfig $config, Closure $handler): bool;
}
