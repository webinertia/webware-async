<?php

declare(strict_types=1);

namespace Webware\Async\Http;

use Async\AsyncCancellation;
use Psr\Http\Message\ResponseInterface;
use Throwable;
use TrueAsync\HttpException;
use TrueAsync\HttpResponse;

use function in_array;
use function strtoupper;

/**
 * Writes a PSR-7 response to the extension response.
 *
 * A response is either buffered (setBody and end) or streamed (write and end), never both, so the mode is fixed by
 * the first body call. Bodies of known size up to the threshold are buffered, others are streamed.
 */
final readonly class ResponseEmitter
{
    private const int CHUNK_SIZE = 65_536;

    public function __construct(
        private int $streamThreshold = 1_048_576,
    ) {}

    /**
     * @throws Throwable
     */
    public function emit(ResponseInterface $response, HttpResponse $out, string $method): void
    {
        $status = $response->getStatusCode();
        $out->setStatusCode($status);

        $reason = $response->getReasonPhrase();
        if ('' !== $reason) {
            $out->setReasonPhrase($reason);
        }

        foreach ($response->getHeaders() as $name => $values) {
            foreach ($values as $value) {
                $out->addHeader((string) $name, $value);
            }
        }

        if ('HEAD' === strtoupper($method) || in_array($status, [204, 304], strict: true)) {
            $out->end();

            return;
        }

        $body = $response->getBody();
        $size = $body->getSize();

        if (null !== $size && $size <= $this->streamThreshold) {
            $out->end((string) $body);

            return;
        }

        $this->stream($response, $out);
    }

    /**
     * @throws Throwable
     */
    private function stream(ResponseInterface $response, HttpResponse $out): void
    {
        $body = $response->getBody();

        try {
            if ($body->isSeekable()) {
                $body->rewind();
            }

            while (! $body->eof()) {
                $chunk = $body->read(self::CHUNK_SIZE);
                if ('' !== $chunk) {
                    $out->write($chunk);
                }
            }

            $out->end();
        } catch (HttpException|AsyncCancellation $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            $out->abort();

            throw $exception;
        }
    }
}
