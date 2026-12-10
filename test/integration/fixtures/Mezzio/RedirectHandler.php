<?php

declare(strict_types=1);

namespace WebwareTestIntegration\Async\Fixtures\Mezzio;

use Laminas\Diactoros\Response\RedirectResponse;
use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

final readonly class RedirectHandler implements RequestHandlerInterface
{
    #[Override]
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        return new RedirectResponse('/ping');
    }
}
