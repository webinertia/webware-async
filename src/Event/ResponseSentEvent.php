<?php

declare(strict_types=1);

namespace Webware\Async\Event;

use Webware\Event\Event;

/**
 * Dispatched after each response the application produced.
 *
 * @api
 */
final class ResponseSentEvent extends Event
{
    public function __construct(
        private string $method,
        private string $path,
        private int $status,
        private float $durationMs,
        private string $workerId,
    ) {
        parent::__construct();
    }

    public function getDurationMs(): float
    {
        return $this->durationMs;
    }

    public function getMethod(): string
    {
        return $this->method;
    }

    public function getPath(): string
    {
        return $this->path;
    }

    public function getStatus(): int
    {
        return $this->status;
    }

    public function getWorkerId(): string
    {
        return $this->workerId;
    }
}
