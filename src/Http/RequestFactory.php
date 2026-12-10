<?php

declare(strict_types=1);

namespace Webware\Async\Http;

use Laminas\Diactoros\Exception\ExceptionInterface as DiactorosException;
use Laminas\Diactoros\ServerRequest;
use Laminas\Diactoros\Stream;
use Laminas\Diactoros\Uri;
use Psr\Http\Message\ServerRequestInterface;
use RuntimeException;
use TrueAsync\HttpException;
use TrueAsync\HttpRequest;
use TrueAsync\UploadedFile;

use function sprintf;

/**
 * Maps the extension request to a PSR-7 server request.
 *
 * Forwarded headers are the application's concern: REMOTE_ADDR is the socket peer.
 */
final readonly class RequestFactory
{
    public function __construct(
        private UploadedFilesNormalizer $files = new UploadedFilesNormalizer(),
    ) {}

    /**
     * @throws DiactorosException
     * @throws HttpException
     * @throws RuntimeException
     */
    public function create(HttpRequest $request): ServerRequestInterface
    {
        $secure = $request->isSecure();
        $host   = $request->getHeader('host') ?? 'localhost';

        /** @var array<non-empty-string, string> $headers */
        $headers = $request->getHeaders();

        $body = new Stream('php://temp', 'wb+');
        $body->write($request->getBody());
        $body->rewind();

        $post = $request->getPost();

        $serverParams = [
            'REQUEST_METHOD'  => $request->getMethod(),
            'SERVER_PROTOCOL' => sprintf('HTTP/%s', $request->getHttpVersion()),
            'REMOTE_ADDR'     => $request->getRemoteAddress(),
            'REMOTE_PORT'     => $request->getRemotePort(),
        ];
        if ($secure) {
            $serverParams['HTTPS'] = 'on';
        }

        /** @var array<array-key, UploadedFile|array<array-key, mixed>> $files */
        $files = $request->getFiles();

        return new ServerRequest(
            serverParams : $serverParams,
            uploadedFiles: $this->files->normalize($files),
            uri          : new Uri(sprintf('%s://%s%s', $secure ? 'https' : 'http', $host, $request->getUri())),
            method       : $request->getMethod(),
            body         : $body,
            headers      : $headers,
            cookieParams : $request->getCookies(),
            queryParams  : $request->getQuery(),
            parsedBody   : [] === $post ? null : $post,
            protocol     : $request->getHttpVersion(),
        );
    }
}
