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
 * Answers after a delay, so a test can have a request in flight when the server is signalled.
 */
final readonly class SlowHandler implements RequestHandlerInterface
{
    private const int DELAY_MICROSECONDS = 1_000_000;

    #[Override]
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        usleep(self::DELAY_MICROSECONDS);

        return new JsonResponse(['slow' => true]);
    }
}
