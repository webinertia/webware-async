<?php

declare(strict_types=1);

namespace WebwareTestIntegration\Async\Fixtures\Mezzio;

use Laminas\Diactoros\Response\JsonResponse;
use Mezzio\Router\RouteResult;
use Override;
use Psl\Type;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Reports what the routing layer handed it: the stamps of the middleware chain, the matched route and its parameter.
 */
final readonly class StampHandler implements RequestHandlerInterface
{
    #[Override]
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $route = $request->getAttribute(RouteResult::class);

        return new JsonResponse([
            'stamps' => Type\vec(Type\string())->assert($request->getAttribute('stamps') ?? []),
            'route'  => $route instanceof RouteResult ? $route->getMatchedRouteName() : null,
            'id'     => $request->getAttribute('id'),
            'token'  => $request->getHeaderLine('X-Token'),
        ]);
    }
}
