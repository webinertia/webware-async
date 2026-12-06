<?php

declare(strict_types=1);

namespace Webware\Async\Http;

use InvalidArgumentException as GlobalInvalidArgumentException;
use Laminas\Diactoros\ServerRequest;
use Laminas\Diactoros\Stream;
use Laminas\Diactoros\Uri;
use Psr\Http\Message\ServerRequestInterface;
use RuntimeException;
use TrueAsync\HttpException;
use TrueAsync\HttpRequest;
use TrueAsync\UploadedFile;

use function is_string;
use function microtime;
use function parse_url;
use function strtoupper;
use function time;

use const PHP_URL_QUERY;

/**
 * Converts the extension request into the PSR-7 request the Mezzio pipeline
 * consumes.
 */
final readonly class PsrRequestFactory
{
    public function __construct(
        private string $scheme = 'http',
        private CookieParser $cookies = new CookieParser(),
        private UploadedFilesNormalizer $uploads = new UploadedFilesNormalizer(),
    ) {}

    /**
     * @throws GlobalInvalidArgumentException
     * @throws RuntimeException
     * @throws HttpException
     */
    public function create(HttpRequest $request): ServerRequestInterface
    {
        $body = new Stream('php://temp', 'wb+');
        $body->write($request->getBody());
        $body->rewind();

        $post = $request->getPost();

        /** @var array<array-key, UploadedFile|array<array-key, mixed>> $files */
        $files = $request->getFiles();

        return new ServerRequest(
            serverParams : $this->serverParams($request),
            uploadedFiles: $this->uploads->normalize($files),
            uri          : $this->uri($request),
            method       : strtoupper($request->getMethod()),
            body         : $body,
            headers      : $this->headers($request),
            cookieParams : $this->cookies->parse($request->getHeader('cookie')),
            queryParams  : $request->getQuery(),
            parsedBody   : [] === $post ? null : $post,
            protocol     : $request->getHttpVersion(),
        );
    }

    /**
     * @return array<non-empty-string, list<string>>
     */
    private function headers(HttpRequest $request): array
    {
        $headers = [];

        foreach ($request->getHeaders() as $name => $value) {
            if ('' === $name) {
                continue;
            }

            $headers[$name] = [$value];
        }

        return $headers;
    }

    private function queryString(string $uri): string
    {
        $query = parse_url($uri, PHP_URL_QUERY);

        return is_string($query) ? $query : '';
    }

    /**
     * @return array<string, mixed>
     */
    private function serverParams(HttpRequest $request): array
    {
        $host    = HostHeader::fromString($request->getHeader('host') ?? 'localhost');
        $version = $request->getHttpVersion();

        $params = [
            'REQUEST_METHOD'     => $request->getMethod(),
            'REQUEST_URI'        => $request->getUri(),
            'QUERY_STRING'       => $this->queryString($request->getUri()),
            'SERVER_PROTOCOL'    => "HTTP/{$version}",
            'HTTP_HOST'          => $request->getHeader('host') ?? 'localhost',
            'SERVER_NAME'        => $host->name,
            'SERVER_PORT'        => (string) $host->portFor($this->scheme),
            'REQUEST_TIME'       => time(),
            'REQUEST_TIME_FLOAT' => microtime(true),
        ];

        $referer = $request->getHeader('referer');
        if (null !== $referer) {
            $params['HTTP_REFERER'] = $referer;
        }

        if ('https' === $this->scheme) {
            $params['HTTPS'] = 'on';
        }

        return $params;
    }

    /**
     * @throws GlobalInvalidArgumentException
     * @throws RuntimeException
     */
    private function uri(HttpRequest $request): Uri
    {
        $host = HostHeader::fromString($request->getHeader('host') ?? 'localhost');

        try {
            $uri = new Uri()
                ->withScheme($this->scheme)
                ->withPath('' === $request->getPath() ? '/' : $request->getPath());

            if ('' !== $host->name) {
                $uri = $uri->withHost($host->name);
            }

            if (null !== $host->port && 0 < $host->port) {
                $uri = $uri->withPort($host->port);
            }

            $query = $this->queryString($request->getUri());
            if ('' !== $query) {
                $uri = $uri->withQuery($query);
            }

            return $uri;
        } catch (GlobalInvalidArgumentException $exception) {
            throw new RuntimeException('Unable to build the request URI.', 0, $exception);
        }
    }
}
