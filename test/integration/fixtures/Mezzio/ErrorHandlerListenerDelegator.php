<?php

declare(strict_types=1);

namespace WebwareTestIntegration\Async\Fixtures\Mezzio;

use Laminas\Stratigility\Middleware\ErrorHandler;
use Psr\Container\ContainerInterface;
use Webware\Async\Http\ClientDisconnectErrorHandler;

use function getenv;

/**
 * Attaches the recording listener to the error handler, which is how an application reports its errors.
 *
 * The service the package builds is its own middleware, not Stratigility's class, so it is not typed as one.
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

        if ($errorHandler instanceof ErrorHandler || $errorHandler instanceof ClientDisconnectErrorHandler) {
            $errorHandler->attachListener($listener);
        }

        return $errorHandler;
    }
}
