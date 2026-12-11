# Research: Mezzio Async Runtime

Sources read on 2026-12-08: `webware-async` at `1.0.x` (0de0909, current with origin), `mezzio/mezzio-swoole`
at its default branch (2c44f15), `mezzio/mezzio` 3.29.0 and `laminas-httphandlerrunner` 2.15.0 as resolved in
`mezzio-bleeding-edge`, and `true-async/ide-helper` 1.x stubs for `TrueAsync\*` and `Async\*`.
The extension itself is not installed on the Windows host, so extension behaviour below is taken from the
stub docblocks and has not been executed.

## 1. How mezzio-swoole achieves "nothing changes for the developer"

| Mechanism | Where | Effect |
|---|---|---|
| Replaces the runner service | `ConfigProvider::getDependencies()` aliases `RequestHandlerRunner::class` to `SwooleRequestHandlerRunner` | `Application::run()` starts the server, so `public/index.php` is unchanged |
| CLI-only dependency override | `PHP_SAPI === 'cli' ? ['dependencies' => ...] : []` | php-fpm and the built-in server keep the stock runner |
| Server events as PSR-14 | `SwooleRequestHandlerRunner` registers every Swoole callback and dispatches a typed event | Behaviour is added by configured listeners, not by subclassing |
| Config-declared listeners | `mezzio-swoole.swoole-http-server.listeners` | Listeners can be appended, replaced or removed (`MergeReplaceKey`) |
| Request listeners chain | `StaticResourceRequestListener` then `RequestHandlerRequestListener` | Static files short-circuit the pipeline |
| `ServerRequestInterface` factory | `ServerRequestSwooleFactory` | Same PSR-7 request the skeleton expects |
| Commands | `mezzio:swoole:start/stop/reload/status` via `laminas-cli` | `start` re-runs the skeleton bootstrap (`pipeline.php` and `routes.php`, both required, which would fail on a host that registers routes through route providers) |
| Process manager | `PidManager` | Makes stop, reload and status possible for a daemonised server |
| Extras | Access log, hot reload (inotify), task workers, `Swoole\Table`, Whoops delegator | Operational parity with a mature stack |

Constraint carried over: mezzio-swoole's own docs state the developer must audit shared state, sessions
and blocking calls. The same applies here and is part of FR-016.

## 2. Audit of the existing webware-async code

| Area | Finding | Verdict |
|---|---|---|
| Entry point | Only `async:start`, which needs `AsyncHandlerFactoryInterface` bound by the host. `mezzio-bleeding-edge` had to add `AsyncApplicationBootstrap`, a `createAsyncApplicationHandler()` function and a config binding. | Replace. Violates Constitution I |
| Runner | None. `RequestHandlerRunnerInterface` is not overridden, so `$app->run()` cannot start the server | Replace |
| Command registration | `ConfigProvider` registers the command factory but no `Webware\Console\ConsoleInterface::class` `commands` entry, so the console menu never lists it. Also it constructs `TrueAsyncServerStarter` inline | Replace |
| Worker model | `WorkerRuntime` is a static handler holder, fed by a closure that must rebuild the whole application | Keep the idea (per-thread holder), redo the contract |
| `AsyncServerInitializer` | 150 lines doing config, bootloader, signals, static mounts and start. Constructs its collaborators in the constructor | Replace with composed, injectable parts |
| Config | `ValueNormalizer` silently turns invalid values into defaults. Defaults are written three times (`ConfigProvider`, each configurator, README). One listener only: no HTTP/2, HTTP/3, unix socket. `hot_reload` is silently ignored when `workers = 1`. | Keep the configurator split, rewrite validation and defaults |
| `PsrRequestFactory` | Derives scheme from configuration and omits `REMOTE_ADDR`. The README says the extension offers no peer or TLS API. Verified against the extension source: `getRemoteAddress()`, `getRemotePort()`, `isSecure()` and `getCookies()` exist (`030-remote-address.phpt`). The README limitation is stale. | Salvage structure, fix mapping |
| Headers | Wrapping each `getHeaders()` value as `[$value]` is correct: the server already combines duplicate request headers (`h1/026`, `h2/029`). An earlier draft called this a defect. It is not | Keep |
| Request body | Copied into `php://temp` whole | Keep for v1, record streaming as a follow-up (`setBodyStreamingEnabled`, `readBody`) |
| `PsrResponseEmitter` | Reads the whole body into a string, so streamed responses are impossible. Does not use `addHeader()` for repeated headers | Rework: buffered for small bodies, `write()` streaming plus `abort()` on failure for large ones |
| `RequestHandlerBridge` | Catches `Throwable`, which also swallows `AsyncCancellation` and `HttpException`, and writes its own 500, bypassing the application's error handling | Rework: do not catch cancellation, let the extension's bailout firewall be the last resort |
| Errors | Uses `LogicException` and `error_log()` directly. No Webware exceptions, no PSR-3 | Replace |
| Events, static policy, access log, stop/reload/status | Absent | New |
| Tests | 4 unit files, 1 integration smoke test. The unit suite cannot run on the current host (no PHP 8.6) and the code is tied to extension classes, so most of it is unreachable without the extension | Redesign around interfaces |
| Tooling | `mago.toml`, `webware-ci.json`, PHPUnit config already aligned; `composer.json` pins PHP `^8.6` | Keep |

Disposition: replace the architecture. Salvage `Http\CookieParser`, `HostHeader`, `UploadedFilesNormalizer`,
`UploadedFileAdapter` and `Runtime\PathResolver` after review, plus the three-way `Config\*Configurator`
split as a pattern. Everything else is rewritten.

## 3. TrueAsync server facts that drive the design

Sources, read 2026-12-08 from local shallow clones in `C:\Users\jsmit\github.com\true-async\`: `server`
(1.1.0, f454c4f, docs, `docs/USAGE.md`, C stubs, 691 phpt tests), `php-async` (e57276f) and
`true-async.github.io` (ab68f9d). Still unexecuted: the extension is not installed on this host.

### Corrections to earlier claims, found by reading source and tests

| Earlier claim | Reality | Evidence |
|---|---|---|
| Trusted proxies make the request reflect the forwarded client | `setTrustedProxies()` affects only the rate limiter. `getRemoteAddress()` stays the socket peer | `core/092-rate-limit-trusted-proxy.phpt`, `USAGE.md` 6.5 |
| Handlers cannot capture objects | An object-bound closure survives the pool fan-out if its class exists in the worker, which the bootloader provides | `core/044-worker-pool-bound-handler.phpt` |
| Chunked output is `write()` | Correct. The reference page lists `send()`, but the C method table has no `send()`. `write()` streams, `setBody()`, `appendBody()` and `end()` buffer. The first body call fixes the mode | `stubs/HttpResponse.php_arginfo.h`, `USAGE.md` 3.5 |
| Bootstrap failure leaves a server answering 500s | The pool fails: logs `worker did not start: <exception>` and `start()` returns `false` | `core/022-bootloader-failure.phpt` |
| A PSR-3 access log is needed | The server writes a native OpenTelemetry access log through `setLogSinks()` under a pool | `observability.md`, `core/060` |
| A request-context wrapper is needed | `Async\request_context()` is native and isolated per request (`core/040`) | `workers.md` |
| `RequestHandlerBridge` catching `Throwable` is safe | `HttpException` extends `AsyncCancellation`, and a client abort cancels the handler. Catching it breaks cancellation. Uncaught failures hit the bailout firewall, which answers 500 and keeps serving | `exceptions.md`, `architecture/server.md` |

Docs drift to expect: pages say "0.6+" while the server is at 1.1.0, the reference lists `send()` that does not
exist, and `USAGE.md` still says there is no worker init hook although the bootloader exists. Source and tests win.

### Facts

- `start()` returns `bool`. Config is frozen once `new HttpServer($config)` runs, so everything must be set first.
- `HttpServer::start()` with `workers = 1` runs the loop on the calling thread and runs no bootloader. With
  `workers > 1` it spawns an `Async\ThreadPool`, deep-copies config and handlers into each worker, and runs the
  `setBootloader()` closure once per worker before it takes work. Each worker is a fresh thread. Anything built
  by the entry script is absent from a worker, and `use` variables of the closure are copied by value.
- The handler may be a bound closure (`$obj->method(...)`). The object is rebuilt in the worker, so its class must be
  loadable there. The per-worker holder from the first design remains the safest way to carry the booted
  application, because a container graph is not a thing to deep-copy.
- The handler can be invoked right after headers, so `awaitBody()` is required unless `setAutoAwaitBody(true)`
  (default true) is relied on. Multipart is always streamed.
- `reload()` and `enableHotReload()` need pool mode. `enableReloadOnSignal()` arms SIGHUP. Development and CI both run
  in Linux containers (`wslc` on the Windows dev host), so `SO_REUSEPORT` balancing and SIGHUP are available. The
  upstream Windows caveats (uneven balancing, no SIGHUP) do not apply and are out of scope.
- Hot reload watches paths inside the container. A Windows path bind-mounted through virtiofs may not deliver file
  change events to the watcher the way a native ext4 mount does. Unverified: T002 must test it, and the fallback is a
  named VHD volume (`wslc volume create --driver vhd`) or the SIGHUP trigger.
- `SO_REUSEPORT` balancing is Linux and BSD, which is what the container provides.
- Under a pool `setLogStream()` is skipped in workers. Use sinks.
- Windows build: the extension's own Windows CI can report a green run with the extension absent (changelog 1.1.0
  era). Not our target, but the integration suite still asserts `extension_loaded('true_async_server')` so an absent
  extension never reads as a pass.
- Per-request child scope is on by default. Rate limiting, compression, static handlers, telemetry (W3C trace
  context), stats, WebSocket, SSE and HTTP/3 are native. Re-implementing any of them in PHP would be wrong.
- Not found anywhere: a daemon mode, a pid file or a status API. `stop()` and `reload()` act on a server object in
  the calling process, so a separate CLI process can only signal it.
- Original notes, kept for the record:
- `HttpServer::start()` with `workers = 1` runs the loop on the calling thread. With `workers > 1` it spawns
  an `Async\ThreadPool`, replicates config and handlers into each worker by deep copy, and runs the
  `setBootloader()` closure once per worker before it takes work. Each worker is a fresh thread with nothing
  loaded. Therefore nothing built by `public/index.php` (container, `Application`, middleware) is available in a worker.
- Handlers are callables copied to workers, so they cannot capture the container. A per-worker holder
  populated by the bootloader is required, which is what `WorkerRuntime` approximated.
- Listener sockets are re-bound by each worker with `SO_REUSEPORT` on Linux, which is where everything here runs.
- Hot reload is "pool mode only". `reload()` restarts workers so they re-run the bootloader.
- Per-request child `Scope` is on by default (`setRequestScope`). Client abort cancels the handler coroutine.
- The server already provides trusted-proxy handling, compression (gzip, brotli, zstd), rate limiting,
  `StaticHandler` policies (dotfiles, symlinks, precompressed, on-missing), stats and telemetry, and log sinks.
  Re-implementing any of these in PHP would be wrong (Constitution II).
- Not found in the stubs: a daemonise option, a pid file, or a status API. `HttpServer::reload()` and
  `stop()` act on a server object in the calling process. A separate CLI process can only signal it.

## 3b. Container runtime on this host (wslc)

Sources: `wslc 3.0.5.0` help output on this host, and the README of the community project
`mhackermsft/wslcontainerdesktop` (WSL Container Desktop, GPL-3.0, not a Microsoft product).

- `wslc` mirrors the Docker CLI. Flags this project needs all exist on `wslc run`: `-p`, `-v`, `--mount`, `-w`,
  `-e`, `--env-file`, `--rm`, `-d`, `--name`, `--network`, `--user`, `--stop-signal`, `--stop-timeout`, `--cap-add`,
  `--health-cmd`. `wslc kill --signal SIGHUP` sends the signal the reload test needs. `wslc volume create --driver vhd`
  gives native ext4.
- There is no `wslc compose`. Microsoft has announced it but it has not shipped. WSL Container Desktop imports a
  `docker-compose.yml` and orchestrates it from a GUI ("desktop-as-daemon"): dependency ordering, health gating, restart
  policies and auto-heal work only while that app is running. It offers no CLI, so scripts, CI and agents cannot drive it.
- Not offered by WSL 3.0.1: `--add-host`, restart-policy semantics beyond the app, `privileged`, `devices`, `sysctls`,
  `init`, `pid`/`ipc`. None are needed here.
- Consequence: this package needs one container, no database and no second service, so the compose gap is nearly
  moot. The integration run is a single `wslc run`. `compose.async.yml` in `mezzio-bleeding-edge` is one service
  and translates directly. A `compose.yml` from the preset (`tooling` with `sleep infinity`) is the Docker and CI
  form, with an equivalent `wslc run -d` for the local form.
- Already on this host: image `trueasync/php-true-async:1.1.0-php8.6` and a running `ble-bench` container publishing
  `127.0.0.1:8080`. T002 starts from that image and must use a different port.

### The TrueAsync base image (inspected 2026-12-08)

`trueasync/php-true-async:1.1.0-php8.6`: Ubuntu 24.04, PHP 8.6.1-dev, ZTS, TrueAsync ABI v0.27.0, runs as root,
`WORKDIR /app`, `CMD ["php","-a"]`, no entrypoint, exposes 9000, default `StopSignal` is `SIGQUIT`, 16 logical CPUs here.

| Present | Absent |
|---|---|
| `true_async`, `true_async_server`, `true_async_clickhouse`, `pcntl`, `posix`, `sockets`, `intl`, `zip`, `mbstring`, `pdo_mysql`, `pdo_pgsql`, `redis`, `igbinary`, Xdebug (`xdebug.mode=off`), OPcache with tracing JIT, `phpize`, `php-config`, `curl` | `composer`, `git`, `unzip`, `pecl`, `pcov` |

Consequences for the `Dockerfile` and docs:

- The preset `Dockerfile` builds on `php:8.6-cli` and compiles extensions with `docker-php-ext-install` and `pecl`. Neither
  exists here, so this package needs its own base. `webware-tools` 2.1.0 (PR #106) now supports this through a `BASE_IMAGE`
  build argument, so this package copies the preset `Dockerfile` and sets `BASE_IMAGE` to the TrueAsync image.
  Measured on 2026-12-08: the new file built identically to the old one on the default base, and built with Composer, git,
  unzip and Mago on top of the TrueAsync image with its extensions intact. Observed along the way, and unrelated to this
  package: the official `php:8.6.0-cli` image has no `pecl`, so the preset's pcov and Xdebug installs fail silently there.
- Composer, git, unzip and Mago must be added. Coverage can use the bundled Xdebug (`XDEBUG_MODE=coverage`), so pcov is not required.
- `opcache.validate_timestamps=0` is set in the image. `enableHotReload()` invalidates the watched trees itself, but
  an ordinary `reload()` or an edited file outside the watch list needs timestamps on. Development uses the same
  `php-dev.ini` approach as `mezzio-bleeding-edge`.
- `SIGQUIT` as the default stop signal is handled by the launcher, but compose and `wslc run` set `SIGTERM` explicitly.
- The image runs as root. Bind mounts then create root-owned files on a Linux host. Documentation must give the
  `--user` / `user:` option and say it is for Linux hosts. Windows hosts through `wslc` do not hit this.
- Docker users see the same image. Nothing here is wslc specific. The wslc-only differences are the missing compose
  command and the virtiofs bind-mount behaviour.

## 3c. T002 prototype: measured results (2026-12-08)

Run in `wslc` 3.0.5.0 on `trueasync/php-true-async:1.1.0-php8.6` (PHP 8.6.1-dev ZTS, TrueAsync ABI 0.27.0), against the real
`mezzio-bleeding-edge` app mounted read-only. The scripts were throwaway and are kept outside the repository. These are
observations, not documentation claims.

| # | Question | Observed |
|---|---|---|
| 1 | Real Mezzio container built inside each worker's bootloader | Works. Both workers booted the app, each with its own instance. `/` returned the HTML page, `/ping` JSON, an unknown path the 404 handler |
| 2 | Routes without `config/routes.php` | Work. The host has no routes file, and `RouteCollectorDelegator` applies the route providers when the container creates the collector |
| 3 | Object-bound handler (`$obj->handle(...)`) across the pool | Works |
| 4 | Balancing across workers | 60 fresh connections split 30 / 30 (Linux container, `SO_REUSEPORT`) |
| 5 | Handler closure contents | **Constraint**: a handler method containing `new class {}` is refused at `start()` with `Cannot transfer closure to another thread: illegal new class declaration`. Classes must be declared outside the transferred code, so the shipped dispatcher stays free of class declarations |
| 6 | Bootstrap order | The autoloader must load before any file that declares a class implementing a PSR interface, in the parent and in each worker |
| 7 | Bootloader that throws | The worker prints the fatal with its trace, `start()` returns `false` at once, the process exits 1 |
| 8 | `workers = 1` | Works with the app built in the launcher process, one worker id |
| 9 | Readiness | 2.8 s from container start to serving. Listeners bind after the bootloader finishes, and boot log lines appear before the port is open |
| 10 | Remote address | `getRemoteAddress()` works. Through `wslc` port publishing it reports the NAT gateway (`169.254.73.254`), not the client, which is an environment effect |
| 11 | Stop with the image default (`SIGQUIT`) | Nothing handles it. `wslc stop` waited 10 s then killed the process, exit 137 |
| 12 | Stop with `SIGTERM` handled by the launcher | Idle stop 0.3 s, `start()` returned `true`, exit 0 |
| 13 | Stop with a 4 s request in flight | The request completed with `200`, then the server exited 0. `wslc stop` took 3.3 s |
| 14 | SIGHUP reload (`enableReloadOnSignal()`), `wslc kill --signal SIGHUP` | Works. All workers replaced, bootloader re-ran, container stayed up. **Not strictly lossless**: 2 failed requests in about 1090 across 4 reloads, both connection resets right after the first reload, while polling with a new connection every 20 to 40 ms. Clients should retry idempotent requests |
| 15 | Client abort | The handler coroutine is cancelled with `TrueAsync\HttpException` and `finally` blocks run |
| 16 | **Stratigility `ErrorHandler` and that cancellation** | **It catches it.** The real `ErrorHandler` service caught the `HttpException`, then returned a normal response with status 499. Every idiomatic Mezzio app has `ErrorHandler` as its outermost middleware, so client aborts become handled errors and reach its listeners. Open design decision |
| 17 | Repeated response headers | `addHeader()` twice gives two `Set-Cookie` headers. `setHeader('X-Multi', ['c','d'])` gives two lines |
| 18 | Streamed `write()` | Chunked transfer, `one two three` in order |
| 19 | `abort()` after a partial chunk | `curl` exit 18 (partial file): the client can tell the body is incomplete |
| 20 | Buffered then `write()` | Throws `HttpServerRuntimeException`: `Response already has a buffered body`. The emitter must pick one mode per response |
| 21 | Hot reload, Windows bind mount (virtiofs), edit made on Windows | **Never reloads** (20 s) |
| 22 | Hot reload, same bind mount, edit made inside the container | Reloads in 0.4 s |
| 23 | Hot reload, VHD (ext4) volume, edit made inside the container | Reloads in 0.4 s |
| 24 | Workaround for 21 | `wslc exec <container> touch <file>` after the Windows edit reloads in 0.5 s |

Consequences:

- A Dev Container (editor server inside the container) should avoid item 21 because its saves happen inside the container.
  Unverified: whether VS Code Dev Containers can drive `wslc`.
- The default bootstrap must not require `config/routes.php` (item 2, D2).
- The launcher must handle `SIGTERM`, `SIGINT` and `SIGQUIT`, and every compose and `run` form must set `SIGTERM` (items 11, 12).
- The dispatcher must not catch `HttpException` or `AsyncCancellation`, and the package needs a position on `ErrorHandler`
  swallowing them (item 16).
- Reload is not guaranteed lossless, so docs say so (item 14).

## 4. Decisions

### D1. Launcher and commands only, no runner override

**Decision (settled 2026-12-10)**: a `Launcher\ServerLauncher` owns config, bootloader, signals and
`start()`. `async:*` commands call it. There is no `RequestHandlerRunnerInterface` alias and no
`Runner\AsyncRequestHandlerRunner`; the question is closed rather than deferred.
**Rationale**: TrueAsync Server docs: `HttpServer::start()` blocks the calling process, and in pool mode the
parent builds no application because the handler is deep-copied and each worker builds its own in the
bootloader. Code at the top of the entry script runs once in the parent and is never reloaded. So
`public/index.php` is not where the application lives, which was the premise behind mezzio-swoole's runner
swap (swoole's callbacks fire where the application is already built).
**Why dropping it rather than keeping it as a convenience**: a long running server in production is started by its
supervisor (systemd unit, container `CMD`, Kubernetes `command`), not by a web server, and that command is
`async:start`. With an alias the same file would mean "handle one request, exit" under FPM and "block forever" under
TrueAsync, which is a lifetime trap for nobody's benefit: the supervisor needs a command either way, and an alias adds a
second start path plus a service that the host may already define.
**Rejected**: ported mezzio-swoole shape as the primary entry, and the alias as a single-worker convenience.

### D2. Worker bootstrap contract

**Decision**: a `Bootstrap\WorkerBootstrapInterface` with one default implementation that mirrors the Mezzio
skeleton: require autoload, `config/container.php`, then `Application`, `MiddlewareFactory`,
`config/pipeline.php`, and return the `Application` as the handler. `config/routes.php` is loaded only if present:
the Webware host has none, because Mezzio's `RouteCollectorDelegator` applies every provider under
`config['router']['route-providers']` when the container creates the `RouteCollector` (read in
`vendor/mezzio/mezzio/src/Router/RouteCollectorDelegator.php`, and seen in `mezzio-bleeding-edge`, whose old
`createAsyncApplicationHandler()` also loads no routes file). Paths and an override service are configurable.
The same definition runs in the launcher process at `workers = 1` and in each worker at `workers > 1`.
**Correction**: an earlier draft required `config/routes.php` like mezzio-swoole's `StartCommand` does. That would
have broken the Webware host.
**Rationale**: only the host can say how its container is built, but the skeleton convention covers the
common case with no host code.
**Rejected**: a required host interface (current design).
**Resolved**: FR-004 (clarification 2026-12-08, option A). No bootstrap file and no replacement service.

### D3. Console integration

**Decision**: Symfony commands in `Console\`, factories in `Console\Container\`, registered under
`Webware\Console\ConsoleInterface::class` `commands`. No `laminas-cli` key.
**Rationale**: owner requirement and the composition doctrine (config aggregation is the integration
surface). `webware-migration` registers this way.
**Note**: that package imports `ConsoleInterface` for `::class` only, so no autoload edge to the console is created.

### D4. Process control for stop, reload, status

**Decision (confirmed by the owner, clarification 2026-12-08)**: the launcher writes a pid file after the server binds and removes it on shutdown.
`async:stop` sends SIGTERM (the launcher awaits it and calls `stop()`), `async:reload` sends SIGHUP, which the
extension handles natively once `enableReloadOnSignal()` is armed, `async:status` checks the pid and optionally reads stats. No daemon mode in v1.
**Rationale**: the extension has no daemon API, and process managers (systemd, container runtimes) are the
standard production answer. The pid file is the only part mezzio-swoole's `PidManager` contributes that is
portable. Measured in T002: `SIGTERM` drains in-flight requests and exits 0, `SIGHUP` replaces all workers, and the
image default `SIGQUIT` is not handled by the extension.
**Resolved**: FR-008 (clarification 2026-12-08, option B).

### D5. Events

**Decision**: PSR-14 events in `Event\`, listeners in `Listener\`, a small provider that dispatches them from
the extension callbacks. Request handling itself is not an event chain in v1. A direct handler call is
simpler and cheaper per request.
**Rationale**: swoole needs an event chain because its callbacks are the only seam. Here the handler is a
plain callable, so request middleware belongs in the Mezzio pipeline, where the developer already works.
Lifecycle events (start, worker start and stop, shutdown) keep the hook surface.
**Rejected**: porting the full `RequestEvent` listener chain.

### D9. Request isolation

**Decision (owner direction, 2026-12-08)**: follow the Laminas View pattern. `Isolation\StatefulServiceInterface`
with `resetState(): void`, instances tracked when obtained and reset after each response (as
`HelperPluginManager::resetState()` does for `StatefulHelperInterface`), plus a configured `service id => method`
list for classes that cannot implement it, and the extension's own `Async\request_context()` for request-scoped
data (no wrapper).
**Rationale**: the `TemplateRendererInterface::addDefaultParam()` hazard from mezzio-swoole's docs is the
canonical failure. Coroutines on one worker interleave, so any request-affine state in a shared service can
be observed by a concurrent request, not only a later one. Reusing the Laminas method name and shape means one
class can implement both interfaces, and Laminas View helpers need no help because `View::render()` already
resets them.
**Resolved, provisionally**: FR-012. The interface name is confirmed. The owner expects to revisit the mechanism when a
real service is met, because app context and the boundary a service is seamed on will decide the right approach. The
tracking mechanism (`laminas-servicemanager` initializer versus the configured list for other containers) and the
`service id => method` fallback are plan decisions that may change.

### D6. Static files

**Decision**: map each mount configuration onto `StaticHandler` setters (index files, on-missing, dotfiles,
symlinks, precompressed, ETag, cache control, hide globs, MIME overrides). No PHP implementation of
conditional requests or gzip.
**Rationale**: mezzio-swoole needed seven PHP middleware for what `StaticHandler` does natively.

### D7. Configuration

**Decision**: `ServerConfigFactory` returns a validated `TrueAsync\HttpServerConfig` built with `Psl\Type` and throwing
`Webware\Core\Exception\ConfigurationException`-style errors. `ConfigProvider` defaults are the only place
defaults live. The config key is the string `'http-server'` as `ConfigProvider::HTTP_SERVER` (owner direction 2026-12-08: the final extension class cannot be required in unit tests, and plain strings are forbidden), with no nested level.
**Rationale**: Webware idiom (`Psl\Type` at config boundaries), and fixes the silent-default behaviour.
**Dependency note**: `webware-core` is a component. To avoid a component-to-component edge, define a local
`Exception\ConfigurationException` implementing a local marker interface, and let the owner decide whether to
align with core later.

### D8. Testing

**Decision**: every extension touchpoint sits behind a small interface (`ServerFactoryInterface`,
`RequestSourceInterface`, `ResponseSinkInterface`). Unit tests use PSR-7 and stubs. `test/integration` runs
the real server inside the TrueAsync image against a minimal Mezzio app and replaces the current smoke test.
**Rationale**: constitution principle II requires the unit suite to run without the extension, and Infection at 95 is
unreachable if most classes need `TrueAsync\*`.

## 5. Parity with mezzio-swoole

| mezzio-swoole feature | Disposition |
|---|---|
| Runner replacement | Replaced by `async:start` launcher. Runner alias optional, decided at T041 (D1) |
| `start`, `stop`, `reload`, `status` | Supported as `async:*` via webware-console (D3, D4) |
| `ServerRequestSwooleFactory`, `SwooleEmitter` | Supported (request bridge, response emitter) |
| PSR-14 lifecycle events | Supported (D5) |
| `RequestEvent` listener chain | Replaced by the Mezzio pipeline |
| Static resource handler with 7 middleware | Replaced by `StaticHandler` (D6) |
| Hot code reload (inotify) | Replaced by extension hot reload (pool mode) |
| Access log (Apache-style formatter, PSR-3 decorator) | Supported, smaller (FR-014) |
| Task workers and `TaskEvent` | Out of scope. Use `Async\TaskGroup`, `Async\Channel`, thread pool |
| `Swoole\Table` | Out of scope. Use `Async\Channel` or an external store |
| Whoops delegator | Supported only if cheap. Deferred |
| Process name, `max_conn`, SSL listeners | Supported through the extension configuration |
| HTTP/2, HTTP/3, unix sockets, rate limiting, compression | New: extension provides, config exposes them |
| WebSocket, SSE, gRPC | Follow-up feature |
