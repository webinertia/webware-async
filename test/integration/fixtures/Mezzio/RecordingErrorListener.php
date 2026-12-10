<?php

declare(strict_types=1);

namespace WebwareTestIntegration\Async\Fixtures\Mezzio;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Throwable;

use function file_put_contents;
use function getenv;
use function json_encode;

use const FILE_APPEND;
use const LOCK_EX;

/**
 * Writes one JSON line per error the application is told about, so a test can prove what was reported.
 */
final readonly class RecordingErrorListener
{
    public function __invoke(Throwable $error, ServerRequestInterface $request, ResponseInterface $response): void
    {
        $file = getenv('ASYNC_ERROR_LOG');
        if (false === $file || '' === $file) {
            return;
        }

        file_put_contents(
            $file,
            json_encode([
                'error'  => $error::class,
                'code'   => $error->getCode(),
                'path'   => $request->getUri()->getPath(),
                'status' => $response->getStatusCode(),
            ])
                . "\n",
            FILE_APPEND | LOCK_EX,
        );
    }
}
