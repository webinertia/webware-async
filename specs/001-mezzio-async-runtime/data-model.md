# Data Model: Mezzio Async Runtime

All types are `final readonly` unless stated. Extension types (`TrueAsync\*`, `Async\*`) appear only in
`Server\TrueAsyncServerAdapter`, `Http\RequestFactory`, `Http\ResponseEmitter`, `Http\UploadedFileAdapter`,
and `Process\Signaller`. Everything else is unit-testable without the extension.

## Configuration under `ConfigProvider::HTTP_SERVER`

The config key is the string `'http-server'`, held as the constant `ConfigProvider::HTTP_SERVER` (coding standards forbid
plain strings). `ServerConfigFactory` reads it, validates the array with a pure step that needs no extension, then returns
a ready `TrueAsync\HttpServerConfig`. There is no package-side config object and no builder. Invalid values throw
`ConfigurationException`. There are no silent fallbacks.

Settings that are not `HttpServerConfig` setters (`bootstrap`, `pid_file`, `stream_threshold`, `reset`) sit in the same
array under constants on `ConfigProvider` (`BOOTSTRAP`, `PID_FILE`, `STREAM_THRESHOLD`, `RESET`). The factory skips them
when configuring the server. Whether they later move under their own interfaces is decided once the classes are laid out.

| Key | Type | Default | Validation |
|---|---|---|---|
| `listeners` | `non-empty-list<array>` | one HTTP/1 listener on `0.0.0.0:8080` | at least one |
| `workers` | `positive-int` | 1 (no pool, a pool is opt-in) | `auto` or integer >= 1, capped by `maxWorkers` |
| `maxWorkers` | `?positive-int` | `null` | optional cap |
| `keepAliveTimeout` | `non-negative-int` | 30 | seconds |
| `readTimeout`, `writeTimeout` | `non-negative-int` | extension default | seconds |
| `shutdownTimeout` | `non-negative-int` | 10 | seconds |
| `maxBodySize` | `positive-int` | 10 MiB | bytes |
| `maxConnections`, `maxInflightRequests` | `?positive-int` | `null` | extension default when null |
| `backpressureTargetMs` | `non-negative-int` | 20 | |
| `compression` | `array` | enabled, extension levels | levels within extension ranges |
| `trustedProxies` | `list<non-empty-string>` | `[]` | CIDR, address or `unix`. Affects only the extension's rate limiter, never `REMOTE_ADDR` |
| `tls` | `?array` | `null` | certificate and key both present and readable |
| `staticMounts` | `list<array>` | `[]` | unique prefixes. Each entry is a static mount, below |
| `hotReload` | `array` | disabled | paths exist |
| `streamThreshold` | `positive-int` | 1 MiB | package setting. Known-size bodies at or below it use buffered mode, others stream |
| `bootstrap` | `array` | skeleton paths | package setting, files readable |
| `pidFile` | `non-empty-string` | `data/async/server.pid` | package setting, directory writable |
| `reset` | `array<non-empty-string, non-empty-string>` | `[]` | package setting. PROVISIONAL, may be dropped: `service id => method name` for classes that cannot implement `StatefulServiceInterface` |
| `log` | `array` (severity mapped to `LogSeverity`, list of sinks) | `Notice`, one stderr sink | sink types limited to `stderr`, `stdout`, `file` |

Relationship rule: `hotReload.enabled` with `workers = 1` is allowed but emits a startup notice, because the
extension supports reload in pool mode only.

## Listener entry

`host`, `port`, `protocol` (`Http1 | Http2 | Http3 | Unix`), `tls: bool`. A unix listener has `path` instead
of `host` and `port`. Validation: port 1 to 65535, `Http3` implies TLS.

## Static mount entry

`prefix` (starts and ends with `/`), `root` (resolved to an absolute directory that exists), `index: list<string>`,
`onMissing: StaticOnMissing` (default fall through to the pipeline), `dotfiles: StaticDotfiles`,
`symlinks: StaticSymlinks`, `precompressed: list<string>`, `etag: bool`, `cacheControl: ?string`,
`hide: list<string>`, `mimeTypes: array<string, string>`. Every field maps to one `StaticHandler` setter.

## Bootstrap paths

`autoload` (default `vendor/autoload.php`), `container` (default `config/container.php`), `pipeline`
(default `config/pipeline.php`), `routes` (optional, default `config/routes.php`, loaded only if the file exists,
because Mezzio route providers are applied by the container). Paths resolve against the application root. There is no
`service` key: a replacement bootstrap was rejected in clarification 2026-12-08.

## WorkerState (mutable, one per thread)

`?RequestHandlerInterface $handler`, `?ContainerInterface $container`, `int $workerId`. Set by the
bootloader, read by `RequestDispatcher`, cleared on worker stop. Not shared across threads.

## Lifecycle events (PSR-14)

| Event | Fired | Payload |
|---|---|---|
| `ServerStartEvent` | before `start()`, once, in the main thread | the `HttpServerConfig` |
| `WorkerStartEvent` | after bootstrap, once per worker | `workerId` |
| `WorkerStopEvent` | on worker shutdown | `workerId` |
| `ResponseSentEvent` | after each response | method, URI, status, duration |
| `ServerShutdownEvent` | on graceful stop | reason (signal or command) |

Events are plain value objects with no extension types, so listeners are testable without the extension.

## Exceptions

`ExceptionInterface` (marker), `ConfigurationException`, `ExtensionNotLoadedException`, `BootstrapException`,
`ProcessControlException`. Configuration failures never implement the PSR-11 container exception interface.

## State transitions: server process

```text
Configured -> Bootstrapping -> Listening -> Draining -> Stopped
                  |                |            ^
                  v                v            |
               Failed         Reloading --------+
```

`Failed` exits non-zero. `Reloading` keeps listeners open and re-runs the bootloader. `Draining` ends at
`shutdownTimeout`.
