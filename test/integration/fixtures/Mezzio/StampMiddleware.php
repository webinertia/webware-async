<?php

declare(strict_types=1);

namespace WebwareTestIntegration\Async\Fixtures\Mezzio;

use Override;
use Psl\Type;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Records that it ran, and in which position, so a test can prove the order of a routed middleware chain.
 */
readonly class StampMiddleware implements MiddlewareInterface
{
    public function __construct(
        private string $stamp = 'stamped',
    ) {}

    #[Override]
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $stamps   = Type\vec(Type\string())->assert($request->getAttribute('stamps') ?? []);
        $stamps[] = $this->stamp;

        return $handler->handle($request->withAttribute('stamps', $stamps));
    }
}
