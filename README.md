# webware/webware-async

[![PHP Version](https://img.shields.io/packagist/php-v/webware/webware-async)](https://packagist.org/packages/webware/webware-async)
[![Latest Version](https://img.shields.io/packagist/v/webware/webware-async)](https://packagist.org/packages/webware/webware-async)
[![License](https://img.shields.io/github/license/webinertia/webware-async)](LICENSE)
[![Continuous Integration](https://github.com/webinertia/webware-async/actions/workflows/required/webinertia/.github/.github/workflows/continuous-integration.yml/badge.svg)](https://github.com/webinertia/webware-async/actions/workflows/required/webinertia/.github/.github/workflows/continuous-integration.yml)
[![codecov](https://codecov.io/gh/webinertia/webware-async/graph/badge.svg)](https://codecov.io/gh/webinertia/webware-async)
[![Mutation testing badge](https://img.shields.io/endpoint?style=flat&url=https%3A%2F%2Fbadge-api.stryker-mutator.io%2Fgithub.com%2Fwebinertia%2Fwebware-async%2F1.0.x)](https://dashboard.stryker-mutator.io/reports/github.com/webinertia/webware-async/1.0.x)

TrueAsync HTTP server integration for Mezzio and Webware applications.

This package does not implement an HTTP server. The server is
`TrueAsync\HttpServer` from the `true_async_server` extension. The package maps
the extension request and response to PSR-7, registers the Mezzio pipeline, and
exposes the configuration the extension needs.

## Requirements

- PHP 8.6+
- `ext-true_async`
- `ext-true_async_server`

## Usage

```php
use Webware\Async\Runtime\AsyncServerInitializer;

$initializer = new AsyncServerInitializer(
    config: [
        'http-server' => [
            'host'    => '0.0.0.0',
            'port'    => 8080,
            'workers' => 'auto',
        ],
    ],
    handler: static fn(): RequestHandlerInterface => $application,
);

$initializer->start();
```

The handler factory runs once per worker. With `workers: 1` it runs before the
server starts. With `workers` greater than 1 it runs inside the extension
bootloader for each worker thread.

## Configuration

```php
'webware-async' => [
    'http-server' => [
        'host'                  => '0.0.0.0',
        'port'                  => 8080,
        'workers'               => 'auto',
        'scheme'                => 'http',
        'keep_alive_timeout'    => 30,
        'shutdown_timeout'      => 10,
        'max_body_size'         => 10_485_760,
        'backpressure_target_ms' => 20,
        'hot_reload'            => [
            'enabled'    => false,
            'paths'      => ['src', 'config'],
            'extensions' => ['php'],
            'debounce_ms' => 300,
            'max_hold_ms' => 2_000,
        ],
        'static' => [
            ['prefix' => '/assets/', 'root' => 'public/assets'],
        ],
    ],
],
```

`workers: 'auto'` resolves through `Async\available_parallelism()`.

## What the extension owns

- listeners, TLS, HTTP/1.1, HTTP/2, HTTP/3
- request parsing and response framing
- keep-alive, timeouts, compression, backpressure
- static files through `TrueAsync\StaticHandler`
- worker threads and the bootloader
- hot reload
- graceful shutdown through `HttpServer::stop()`

## What this package owns

- `AsyncServerInitializer`, which configures and starts the extension server
- `Console\AsyncStartCommand`, the `async:start` command
- `AsyncHandlerFactoryInterface`, which the host application binds to its application bootstrap
- `PsrRequestFactory`, which maps `TrueAsync\HttpRequest` to a PSR-7 request
- `PsrResponseEmitter`, which maps a PSR-7 response to `TrueAsync\HttpResponse`
- `UploadedFileAdapter`, which maps extension uploads to PSR-7 uploads

## Limitations

- `REMOTE_ADDR` is not available because `TrueAsync\HttpRequest` exposes no peer
  address API. `HTTP_REFERER` and the other headers are mapped.
- TLS scheme detection is configuration-driven through `scheme`. The request
  object does not expose whether the connection is TLS.
- Request body streaming is not enabled. The initializer awaits the complete
  body before invoking the PSR-7 pipeline.
