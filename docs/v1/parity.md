# Parity with mezzio-swoole

What this package covers from `mezzio/mezzio-swoole`, and what it deliberately does not.

| mezzio-swoole feature | Here |
|---|---|
| Runner replacement for `RequestHandlerRunnerInterface` | `async:start` runs the server. There is no runner override and no `public/index.php` change |
| `start`, `stop`, `reload`, `status` commands | `async:start`, `async:stop`, `async:reload`, `async:status` |
| `ServerRequestSwooleFactory`, `SwooleEmitter` | `Http\RequestFactory` and `Http\ResponseEmitter` |
| PSR-14 lifecycle events | `ServerStartEvent`, `WorkerStartedEvent`, `ResponseSentEvent`, `ServerStoppedEvent` |
| `RequestEvent` listener chain | Replaced by the Mezzio pipeline itself |
| Static resource handler built from seven middleware | `TrueAsync\StaticHandler` per mount, configured with `static` |
| Hot code reload through inotify | The extension's hot reload, pool only |
| Apache-style access log through a PSR-3 decorator | The extension's native access log sink, category `access` |
| Whoops error page delegator | Not shipped. Use a response generator with the error handler |
| Process name, connection limits, TLS listeners | Extension configuration: `listeners`, `max_connections`, `tls` |
| Task workers and `TaskEvent` | Out of scope. Use `Async\TaskGroup`, `Async\Channel`, or the thread pool directly |
| `Swoole\Table` shared memory | Out of scope. Use `Async\Channel` or an external store |

## New here, not in mezzio-swoole

- HTTP/2, HTTP/3, unix socket listeners and gRPC handlers through the extension
- Per-listener protocol and TLS selection
- Backpressure target and inflight request limits in configuration
- A native access log with OpenTelemetry attributes
- A pool where every worker builds its own container, with worker identity in events

## Deliberately absent

- **Runtime statistics over the wire.** `HttpServer::getStats()` only works inside the server process, and `async:status`
  is a separate process. The pid file carries what is knowable from outside.
- **WebSocket, SSE and gRPC application APIs.** The extension can do them; the package does not expose them yet.
- **Request isolation middleware.** A worker builds one container per worker, not per request. Stateful services stay the
  application's problem, as they are anywhere else.
