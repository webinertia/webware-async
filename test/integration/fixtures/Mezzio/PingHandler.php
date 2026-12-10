<?php

declare(strict_types=1);

namespace WebwareTestIntegration\Async\Fixtures\Mezzio;

use Laminas\Diactoros\Response\JsonResponse;
use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

final readonly class PingHandler implements RequestHandlerInterface
{
    public function __construct(
        private WorkerIdentity $identity,
    ) {}

    #[Override]
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        return new JsonResponse([
            'worker'  => $this->identity->id,
            'version' => $this->identity->version,
            'remote'  => $request->getServerParams()['REMOTE_ADDR'] ?? null,
        ]);
    }
}
