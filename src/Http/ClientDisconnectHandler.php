<?php

declare(strict_types=1);

namespace Webware\Async\Http;

use Laminas\Diactoros\Response\EmptyResponse;
use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Throwable;
use TrueAsync\HttpException;

/**
 * Answers a request whose client has gone away, so it never reaches an error reporter as an application error.
 *
 * The extension cancels the handler coroutine with an HttpException carrying status 499 when the client disconnects.
 * Stratigility's ErrorHandler catches every throwable, so a disconnect would otherwise be reported to the
 * application's error listeners, where it looks like a bug and pollutes error rates. Only that status is answered
 * here: every other throwable is rethrown and reported exactly as before.
 */
final readonly class ClientDisconnectHandler implements RequestHandlerInterface
{
    private const int CLIENT_CLOSED_REQUEST = 499;

    public function __construct(
        private RequestHandlerInterface $handler,
    ) {}

    /**
     * @throws Throwable
     */
    #[Override]
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        try {
            return $this->handler->handle($request);
        } catch (HttpException $exception) {
            if (self::CLIENT_CLOSED_REQUEST !== $exception->getCode()) {
                throw $exception;
            }

            return new EmptyResponse(self::CLIENT_CLOSED_REQUEST);
        }
    }
}
