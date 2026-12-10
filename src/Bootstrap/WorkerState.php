<?php

declare(strict_types=1);

namespace Webware\Async\Bootstrap;

use Psr\Container\ContainerInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Random\RandomException;
use Webware\Async\Exception\BootstrapException;

use function bin2hex;
use function random_bytes;
use function uniqid;

/**
 * Holds the application of the current thread.
 *
 * Statics are per thread under the extension, so each worker holds its own application.
 */
final class WorkerState
{
    private static ?RequestHandlerInterface $handler = null;

    private static ?ContainerInterface $container = null;

    private static ?string $id = null;

    public static function clear(): void
    {
        self::$handler   = null;
        self::$container = null;
        self::$id        = null;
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

    /**
     * Identifies this thread, so a pool can tell its workers apart. Stable for the life of the thread.
     */
    public static function id(): string
    {
        if (null !== self::$id) {
            return self::$id;
        }

        try {
            self::$id = bin2hex(random_bytes(
                length: 4,
            ));
        } catch (RandomException) {
            self::$id = uniqid(
                prefix: 'worker-',
            );
        }

        return self::$id;
    }

    public static function set(RequestHandlerInterface $handler, ContainerInterface $container): void
    {
        self::$handler   = $handler;
        self::$container = $container;
    }
}
