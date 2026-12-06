<?php

declare(strict_types=1);

namespace WebwareTestIntegration\Async\Fixtures;

use Laminas\Diactoros\Response;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Webware\Async\Runtime\AsyncServerInitializer;

use function dirname;
use function http_build_query;
use function sprintf;

require
    dirname(
        path  : __DIR__,
        levels: 3,
    ) . '/vendor/autoload.php';

$port = (int) ($argv[1] ?? 0);

$handler = new class implements RequestHandlerInterface {
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $response = new Response();

        $response
            ->getBody()
            ->write(sprintf(
                'path=%s query=%s cookie=%s',
                $request->getUri()->getPath(),
                http_build_query($request->getQueryParams()),
                $request->getCookieParams()['session'] ?? '',
            ));

        return $response
            ->withStatus(200)
            ->withHeader('X-Test', 'true');
    }
};

new AsyncServerInitializer(
    config : [
        'http-server' => [
            'host'       => '127.0.0.1',
            'port'       => $port,
            'workers'    => 1,
            'hot_reload' => [
                'enabled' => false,
            ],
        ],
    ],
    handler: static fn(): RequestHandlerInterface => $handler,
)->start();
