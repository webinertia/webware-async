<?php

declare(strict_types=1);

namespace WebwareTestIntegration\Async\Fixtures\Mezzio;

use Laminas\Diactoros\Response\EmptyResponse;
use Override;
use Psl\Type;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Answers with the status in the query string, so a test can ask for a status that must carry no body.
 */
final readonly class StatusHandler implements RequestHandlerInterface
{
    #[Override]
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $query = Type\shape(
            ['code' => Type\optional(Type\string())],
            allowUnknownFields: true,
        )->assert($request->getQueryParams());

        return new EmptyResponse((int) ($query['code'] ?? 200));
    }
}
