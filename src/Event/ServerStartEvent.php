<?php

declare(strict_types=1);

namespace Webware\Async\Event;

use TrueAsync\HttpServerConfig;
use Webware\Event\Event;

/**
 * Dispatched once, in the main thread, before the server starts.
 *
 * @api
 */
final class ServerStartEvent extends Event
{
    public function __construct(
        private HttpServerConfig $config,
    ) {
        parent::__construct();
    }

    public function getConfig(): HttpServerConfig
    {
        return $this->config;
    }
}
