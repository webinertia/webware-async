<?php

declare(strict_types=1);

namespace Webware\Async\Process;

use Override;

use function posix_get_last_error;
use function posix_kill;

/**
 * Signals a process on this host through ext-posix.
 */
final readonly class PosixSignaller implements SignallerInterface
{
    private const int EPERM = 1;

    #[Override]
    public function isRunning(int $pid): bool
    {
        // A process that exists but belongs to another user answers EPERM, which still means it is running.
        return (
            posix_kill(
                process_id: $pid,
                signal    : 0,
            )
                || self::EPERM === posix_get_last_error()
        );
    }

    #[Override]
    public function signal(int $pid, int $signal): bool
    {
        return posix_kill($pid, $signal);
    }
}
