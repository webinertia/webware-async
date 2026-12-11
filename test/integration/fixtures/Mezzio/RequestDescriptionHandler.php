<?php

declare(strict_types=1);

namespace WebwareTestIntegration\Async\Fixtures\Mezzio;

use Laminas\Diactoros\Response\JsonResponse;
use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\UploadedFileInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Describes the request exactly as the application sees it, so a test can compare it with the wire request.
 */
final readonly class RequestDescriptionHandler implements RequestHandlerInterface
{
    #[Override]
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $files = [];
        foreach ($request->getUploadedFiles() as $key => $file) {
            if (! $file instanceof UploadedFileInterface) {
                continue;
            }

            $files[(string) $key] = [
                'name'  => $file->getClientFilename(),
                'size'  => $file->getSize(),
                'type'  => $file->getClientMediaType(),
                'error' => $file->getError(),
                'body'  => (string) $file->getStream(),
            ];
        }

        $server = $request->getServerParams();

        return new JsonResponse([
            'method'        => $request->getMethod(),
            'scheme'        => $request->getUri()->getScheme(),
            'host'          => $request->getUri()->getHost(),
            'path'          => $request->getUri()->getPath(),
            'query'         => $request->getQueryParams(),
            'cookies'       => $request->getCookieParams(),
            'parsed'        => $request->getParsedBody(),
            'body'          => (string) $request->getBody(),
            'files'         => $files,
            'remote_addr'   => $server['REMOTE_ADDR'] ?? null,
            'remote_port'   => $server['REMOTE_PORT'] ?? null,
            'forwarded_for' => $request->getHeaderLine('X-Forwarded-For'),
        ]);
    }
}
