# webware-async

TrueAsync HTTP server integration for Mezzio and Webware applications.

The server is `TrueAsync\HttpServer` from the `true_async_server` extension. This package maps the extension to PSR-7,
runs a Mezzio application inside it, and exposes the extension settings as configuration. The application keeps writing
idiomatic Mezzio: the pipeline, the routes, the handlers and `public/index.php` do not change.

## The mental model

There are three layers, and knowing which one owns a behaviour saves time:

| Layer | Owns |
|---|---|
| The extension | listeners, TLS, HTTP/1.1 to HTTP/3, request parsing, response framing, keep-alive, timeouts, compression, backpressure, static files, workers, hot reload, graceful shutdown |
| This package | configuration, the PSR-7 bridge, the Mezzio bootstrap, the console commands, process control, lifecycle events, the error handler |
| The application | the middleware pipeline, the routes, the handlers, the services |

## Pages

| Page | What it covers |
|---|---|
| [installation.md](installation.md) | requirements, installing, registering the provider, proving it works |
| [configuration.md](configuration.md) | every key, defaults, listeners, logging, bootstrap paths |
| [commands.md](commands.md) | `async:start`, `async:stop`, `async:reload`, `async:status`, exit codes, signals |
| [workers.md](workers.md) | one worker or a pool, what each worker builds, memory and throughput |
| [hot-reload.md](hot-reload.md) | watching files in a pool, and the bind-mount caveat |
| [static-files.md](static-files.md) | serving assets through the extension |
| [events.md](events.md) | lifecycle events and the dispatcher contract |
| [errors.md](errors.md) | failure responses, client disconnects, the replaced error handler |
| [containers.md](containers.md) | `wslc` and Docker forms, base image requirements |
| [parity.md](parity.md) | what this replaces from mezzio-swoole, and what is deliberately absent |
| [migration.md](migration.md) | moving off the exploratory `AsyncServerInitializer` API |

## Requirements

- PHP 8.6+
- `ext-true_async`
- `ext-true_async_server`
