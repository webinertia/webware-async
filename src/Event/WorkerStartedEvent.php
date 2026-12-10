<?php

declare(strict_types=1);

namespace Webware\Async\Event;

use Webware\Event\Event;

/**
 * Dispatched once per worker, after that worker built its application.
 *
 * @api
 */
final class WorkerStartedEvent extends Event
{
    public function __construct(
        private string $workerId,
    ) {
        parent::__construct();
    }

    public function getWorkerId(): string
    {
        return $this->workerId;
    }
}
