<?php

declare(strict_types=1);

namespace Webware\Async\Process;

/**
 * @api
 */
interface SignallerInterface
{
    public function isRunning(int $pid): bool;

    public function signal(int $pid, int $signal): bool;
}
