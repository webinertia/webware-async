<?php

declare(strict_types=1);

namespace Webware\Async\Http;

use Laminas\Stratigility\Middleware\ErrorHandler as StratigilityErrorHandler;
use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * The error handler of an application served by this package.
 *
 * It wraps Stratigility's handler, so the application keeps its error responses and its listeners, and gives it a
 * handler that answers client disconnects itself. The extension cancels the handler coroutine with an HttpException
 * carrying status 499 when the client disconnects, and Stratigility's handler catches every throwable, so without this
 * a disconnect would reach the application's error listeners where it looks like a bug. Every other throwable is
 * reported as before.
 *
 * The package registers this class as the error handler service, so an application needs no code change. Listeners
 * attach exactly as before, because attachListener() forwards to the handler this class wraps.
 */
final readonly class ErrorHandler implements MiddlewareInterface
{
    public function __construct(
        private StratigilityErrorHandler $errorHandler,
    ) {}

    /**
     * Adds a listener to the handler, which is how an application reports the errors it sees.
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
