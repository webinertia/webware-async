<?php

declare(strict_types=1);

namespace Webware\Async\Launcher;

/**
 * @api
 */
interface LauncherInterface
{
    /**
     * Starts the server and blocks until it stops.
     *
     * @param array<string, mixed> $overrides settings that replace the configured ones for this run
     * @return int the process exit code: 0 after a graceful stop, 1 when the server could not start
     */
    public function launch(array $overrides = []): int;
}
