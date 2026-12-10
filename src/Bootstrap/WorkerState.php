<?php

declare(strict_types=1);

namespace Webware\Async\Bootstrap;

use Psr\Container\ContainerInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Webware\Async\Exception\BootstrapException;

/**
 * Holds the application of the current thread.
 *
 * Statics are per thread under the extension, so each worker holds its own application.
 */
final class WorkerState
{
    private static ?RequestHandlerInterface $handler = null;

    private static ?ContainerInterface $container = null;

    public static function clear(): void
    {
        self::$handler   = null;
        self::$container = null;
    }

    public static function container(): ?ContainerInterface
    {
        return self::$container;
    }

    /**
     * @throws BootstrapException
     */
    public static function handler(): RequestHandlerInterface
    {
        return self::$handler ?? throw new BootstrapException('The worker has no application: bootstrap did not run.');
    }

    public static function set(RequestHandlerInterface $handler, ContainerInterface $container): void
    {
        self::$handler   = $handler;
        self::$container = $container;
    }
}
