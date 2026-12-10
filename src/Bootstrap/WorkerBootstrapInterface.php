<?php

declare(strict_types=1);

namespace Webware\Async\Bootstrap;

/**
 * @api
 */
interface WorkerBootstrapInterface
{
    /**
     * Builds the application for the current thread and stores it in WorkerState.
     */
    public function boot(): void;
}
