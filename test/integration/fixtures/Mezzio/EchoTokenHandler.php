<?php

declare(strict_types=1);

namespace WebwareTestIntegration\Async\Fixtures\Mezzio;

use Laminas\Diactoros\Response\JsonResponse;
use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

use function usleep;

/**
 * Answers with the token it was called with, after a delay, so overlapping requests can be compared.
 *
 * If the bridge shared any per-request state between coroutines, a request would come back under another token.
 */
final readonly class EchoTokenHandler implements RequestHandlerInterface
{
    private const int DELAY_MICROSECONDS = 100_000;

    public function __construct(
        private WorkerIdentity $identity,
    ) {}

    #[Override]
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $token = $request->getQueryParams()['token'] ?? null;

        usleep(self::DELAY_MICROSECONDS);

        return new JsonResponse([
            'token'  => $token,
            'worker' => $this->identity->id,
            'method' => $request->getMethod(),
            'path'   => $request->getUri()->getPath(),
        ]);
    }
}
