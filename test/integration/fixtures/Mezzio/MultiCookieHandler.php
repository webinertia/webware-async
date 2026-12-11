<?php

declare(strict_types=1);

namespace WebwareTestIntegration\Async\Fixtures\Mezzio;

use Laminas\Diactoros\Response\EmptyResponse;
use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Answers with two cookies, which must reach the client as two headers.
 */
final readonly class MultiCookieHandler implements RequestHandlerInterface
{
    #[Override]
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        return new EmptyResponse()
            ->withAddedHeader('Set-Cookie', 'first=one; Path=/')
            ->withAddedHeader('Set-Cookie', 'second=two; Path=/');
    }
}
