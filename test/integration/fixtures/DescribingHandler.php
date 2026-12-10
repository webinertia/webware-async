<?php

declare(strict_types=1);

namespace WebwareTestIntegration\Async\Fixtures;

use Laminas\Diactoros\Response\JsonResponse;
use Laminas\Diactoros\Response\TextResponse;
use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

use function str_repeat;

/**
 * Fixture application for the integration suite: it describes the request it received.
 */
final class DescribingHandler implements RequestHandlerInterface
{
    #[Override]
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $path = $request->getUri()->getPath();

        if ('/big' === $path) {
            return new TextResponse(str_repeat(
                string: 'x',
                times : 5000,
            ));
        }

        if ('/redirect' === $path) {
            return new TextResponse('', 302, ['Location' => '/hello']);
        }

        return new JsonResponse([
            'method'  => $request->getMethod(),
            'uri'     => (string) $request->getUri(),
            'query'   => $request->getQueryParams(),
            'cookies' => $request->getCookieParams(),
            'post'    => $request->getParsedBody(),
            'body'    => (string) $request->getBody(),
            'remote'  => $request->getServerParams()['REMOTE_ADDR'] ?? null,
            'agent'   => $request->getHeaderLine('User-Agent'),
        ]);
    }
}
