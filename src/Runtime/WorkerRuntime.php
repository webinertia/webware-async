<?php

declare(strict_types=1);

namespace Webware\Async\Runtime;

use LogicException;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Holds the application handler built for the current TrueAsync worker.
 *
 * The extension deep-copies the registered handler into every worker thread.
 * This holder gives that shared bridge access to the per-worker application
 * built by the bootloader.
 */
final class WorkerRuntime
{
    private static ?RequestHandlerInterface $handler = null;

    public static function clear(): void
    {
        self::$handler = null;
    }

    /**
     * @throws LogicException
     */
    public static function handler(): RequestHandlerInterface
    {
        return (
            self::$handler ?? throw new LogicException(
                'The worker application handler has not been initialized.',
            )
        );
    }

    public static function set(RequestHandlerInterface $handler): void
    {
        self::$handler = $handler;
    }
}
