<?php

declare(strict_types=1);

namespace Webware\Async\Process;

/**
 * What the running server recorded about itself in the pid file.
 */
final readonly class PidRecord
{
    /**
     * @param list<string> $listeners host:port, or unix:path
     */
    public function __construct(
        public int $pid,
        public int $workers,
        public array $listeners,
    ) {}
}
