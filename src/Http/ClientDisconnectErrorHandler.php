<?php

declare(strict_types=1);

namespace Webware\Async\Http;

use Laminas\Stratigility\Middleware\ErrorHandler;
use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Stands in for Stratigility's ErrorHandler and gives it a handler that answers client disconnects itself.
 *
 * The extension cancels the handler coroutine with an HttpException carrying status 499 when the client disconnects,
 * and ErrorHandler catches every throwable, so a disconnect would reach the application's error listeners, where it
 * looks like a bug. Only that status is answered here: every other throwable is reported as before.
 *
 * The package registers this class as the ErrorHandler service, so an application needs no code change. Error listeners
 * attach exactly as before, because attachListener() forwards to the error handler this class composes.
 */
final readonly class ClientDisconnectErrorHandler implements MiddlewareInterface
{
    public function __construct(
        private ErrorHandler $errorHandler,
    ) {}

    /**
     * Adds a listener to the error handler, which is how an application reports the errors it sees.
     */
    public function attachListener(callable $listener): void
    {
        $this->errorHandler->attachListener($listener);
    }

    #[Override]
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        return $this->errorHandler->process($request, new ClientDisconnectHandler($handler));
    }
}
