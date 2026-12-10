<?php

declare(strict_types=1);

namespace WebwareTestIntegration\Async\Fixtures\Mezzio;

use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

use function trigger_error;

use const E_USER_ERROR;

/**
 * Fails the way a PHP fatal error does, which no PHP code can catch.
 */
final readonly class FatalHandler implements RequestHandlerInterface
{
    #[Override]
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        trigger_error('The fixture handler failed fatally on purpose.', E_USER_ERROR);

        return new PingHandler(new WorkerIdentity())->handle($request);
    }
}
