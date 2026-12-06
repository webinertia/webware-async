<?php

declare(strict_types=1);

namespace Webware\Async\Http;

use Psr\Http\Message\ResponseInterface;
use TrueAsync\HttpResponse;

use function in_array;
use function is_string;

/**
 * Writes a PSR-7 response into the extension response.
 *
 * The extension owns framing, keep-alive, compression, and transfer encoding.
 * This class only copies status, headers, and body.
 */
final readonly class PsrResponseEmitter
{
    /**
     * @throws \RuntimeException
     */
    public function emit(
        ResponseInterface $psrResponse,
        HttpResponse $response,
        string $method = 'GET',
    ): void {
        $response->setStatusCode($psrResponse->getStatusCode());

        $reason = $psrResponse->getReasonPhrase();
        if ('' !== $reason) {
            $response->setReasonPhrase($reason);
        }

        foreach ($psrResponse->getHeaders() as $name => $values) {
            if (! is_string($name)) {
                continue;
            }

            $response->setHeader($name, $values);
        }

        $body = $psrResponse->getBody();

        if ('HEAD' === $method) {
            $size = $body->getSize();

            if (null !== $size && ! $psrResponse->hasHeader('Content-Length')) {
                $response->setHeader('Content-Length', (string) $size);
            }

            $response->end();
            return;
        }

        if (in_array(
            needle  : $psrResponse->getStatusCode(),
            haystack: [204, 304],
            strict  : true,
        )) {
            $response->end();
            return;
        }

        if ($body->isSeekable()) {
            $body->rewind();
        }

        $response->end($body->getContents());
    }
}
