<?php

declare(strict_types=1);

namespace Webware\Async\Event;

use Webware\Event\Event;

/**
 * Dispatched once, in the main thread, after the server stopped.
 *
 * @api
 */
final class ServerStoppedEvent extends Event
{
    public function __construct(
        private bool $graceful,
    ) {
        parent::__construct();
    }

    /**
     * True when start() returned normally, false when the server could not start.
     */
    public function isGraceful(): bool
    {
        return $this->graceful;
    }
}
