<?php

declare(strict_types=1);

namespace WebwareTestIntegration\Async\Fixtures\Mezzio;

use Laminas\Stratigility\Middleware\ErrorHandler as StratigilityErrorHandler;
use Psr\Container\ContainerInterface;
use Webware\Async\Http\ErrorHandler;

use function getenv;

/**
 * Attaches the recording listener to the error handler, which is how an application reports its errors.
 *
 * The service the package builds is its own middleware, so the check accepts either the package handler or the
 * Stratigility one it wraps, which is what a delegator of an application sees depending on provider order.
 */
final readonly class ErrorHandlerListenerDelegator
{
    public function __invoke(ContainerInterface $container, string $name, callable $callback): mixed
    {
        $errorHandler = $callback();

        if (false === getenv('ASYNC_ERROR_LOG')) {
            return $errorHandler;
        }

        /** @var RecordingErrorListener $listener */
        $listener = $container->get(RecordingErrorListener::class);

        if ($errorHandler instanceof ErrorHandler || $errorHandler instanceof StratigilityErrorHandler) {
            $errorHandler->attachListener($listener);
        }

        return $errorHandler;
    }
}
