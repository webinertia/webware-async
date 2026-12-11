# Feature Specification: Mezzio Async Runtime

**Feature Branch**: `spec/001-mezzio-async-runtime`

**Created**: 2026-12-08

**Status**: Draft

**Input**: User description: "Provide the equivalent of mezzio/mezzio-swoole on the TrueAsync runtime. Once webware-async is installed in a Mezzio application, the developer keeps building with idiomatic Mezzio patterns while the application is served by an async runtime."

## Clarifications

### Session 2026-12-08

- Q: Replace the existing exploratory code or refactor it? → A: Replace the architecture, salvage the Http mappers and the config configurators.
- Q: How does the host start the server? → A: `async:start` is the only entry. `HttpServer::start()` blocks the calling process and, in pool mode, the parent builds no application: each worker builds its own in the bootloader. There is no `RequestHandlerRunnerInterface` override, so `public/index.php` is not the server entry; it stays as it is for FPM and for the console. Settled 2026-12-10 (T041, research D1).
- Q: How should a shared service be marked so it is cleaned up between requests? → A: Owner direction: "Laminas view is already async ready and its helpers provide a resetState method. We should follow that same pattern where possible." Confirmed 2026-12-08: a `StatefulServiceInterface` with a `resetState` method. Owner note: this is provisional ("we will need to revisit this once we encounter it in practice ... I doubt a single approach will work for all services. App context and on which boundary the service is seamed on is going to play a huge role"). The tracking mechanism and the configured `service id => method` fallback are NOT confirmed and are expected to change when the first real service needs it.
- Q: How should an application tell `webware-async` how to build itself in each worker: standard Mezzio files only, or also a bootstrap file? → A: Option A: the standard files only, each path overridable in configuration. (The owner questioned building per worker; recorded answer: the application is built once per worker at startup and on reload, never per request, because workers are threads that share no PHP state. `workers = 1` shares one container across all concurrent requests.)
- Q: Should version one include stop, reload and status commands, or only start? → A: Option B: `async:start`, `async:stop`, `async:reload` and `async:status`, driven by a pid file and signals.
- Q: Should `webware-async` do something about Stratigility's `ErrorHandler` catching client disconnects as 499 errors? → A: Yes, option B: ship a delegator that keeps `ErrorHandler`'s behaviour but stops client disconnects being reported to error listeners as application errors. Mechanism to be proven in T023c.
- Q: Which console integration? → A: `webware-console` is a hard requirement. Commands are Symfony Console commands registered under `Webware\Console\ConsoleInterface::class`, so they appear in the console menu with every other command. There is no `laminas-cli` registration.
- Q: Should `webware-async` list `webware-console` as a required Composer dependency, or only register its commands under the console's config key? → A: Only register them (option A). No `require`. `webware/webware-console` goes in `require-dev` and `suggest`, the skeleton installs it, and the composition doctrine (no component requires another) holds.

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Adopt with no application changes (Priority: P1)

A developer with a working Mezzio application installs `webware/webware-async`, adds its `ConfigProvider`
(or lets the Laminas component installer do it), and starts the server. The application's pipeline,
routes, middleware, templates and container configuration are untouched. No bootstrap class, factory or
interface implementation is added to the application.

**Why this priority**: This is the package's reason to exist and its stated key constraint. Today the host
must write `AsyncApplicationBootstrap`, bind `AsyncHandlerFactoryInterface`, and keep a parallel
`createAsyncApplicationHandler()` function in sync with `public/index.php`. That is the opposite of idiomatic.

**Independent Test**: In an unmodified Mezzio skeleton, require the package, run
`php vendor/bin/webware async:start` inside the TrueAsync image, and request a routed URL. The response is
byte-identical to the one the same pipeline produces under php-fpm, apart from server-owned headers.

**Acceptance Scenarios**:

1. **Given** a stock Mezzio skeleton plus this package's provider, **When** the developer runs `php vendor/bin/webware async:start`, **Then** the TrueAsync server starts and serves the application's routes.
2. **Given** the same application, **When** the developer runs the command from the `webware-console` menu, **Then** the result is the same as scenario 1.
3. **Given** the package is installed and the application is served by php-fpm or the built-in server, **When** a request arrives, **Then** nothing changes and no async service is touched.
4. **Given** the application's `config/` and `src/`, **When** the package is added, **Then** no file in them needs to change.

---

### User Story 2 - Faithful PSR-7 request and response mapping (Priority: P1)

Middleware written against PSR-7 sees the same request it would see under php-fpm, and the response it
returns reaches the client intact.

**Why this priority**: Every other feature is worthless if routing, auth, sessions, body parsing or
redirects behave differently.

**Independent Test**: A contract suite feeds extension request fakes through the request factory and asserts
the resulting `ServerRequestInterface`; a second suite feeds PSR-7 responses through the emitter and asserts
the extension response calls.

**Acceptance Scenarios**:

1. **Given** a request with query, cookies, form body, JSON body and file uploads, **When** it is mapped, **Then** `getQueryParams()`, `getCookieParams()`, `getParsedBody()`, `getBody()` and `getUploadedFiles()` match the wire request.
2. **Given** a request over a TCP or Unix connection, **When** it is mapped, **Then** `REMOTE_ADDR` and `REMOTE_PORT` come from `getRemoteAddress()` and `getRemotePort()` (the socket peer), and the URI scheme and `HTTPS` come from `isSecure()`, not configuration.
3. **Given** the application sits behind a proxy, **When** forwarded headers arrive, **Then** this package does not interpret them. `setTrustedProxies()` affects only the extension's rate limiter, and `getRemoteAddress()` stays the socket peer by design. Forwarded-header handling is the application's, through the standard Laminas Diactoros forwarded-header request filter or equivalent middleware, and the docs say so.
4. **Given** a response with several `Set-Cookie` values, **When** it is emitted, **Then** every value reaches the client as a separate header (`addHeader()` per value).
5. **Given** HEAD, 204 and 304 responses, **When** they are emitted, **Then** no body is written and `Content-Length` is correct for HEAD.
6. **Given** a handler throws, **When** the exception escapes the pipeline, **Then** the application's own error handler produces the response. If it still escapes, the extension's bailout firewall answers 500 and the worker keeps serving. A `TrueAsync\HttpException` or `Async\AsyncCancellation` MUST pass through untouched.

---

### User Story 3 - Multi-worker serving with the application booted per worker (Priority: P1)

The server runs several worker threads. Each worker holds its own container and application, built from
the host's own bootstrap files, so no object crosses a thread boundary.

**Why this priority**: The extension deep-copies handlers into fresh threads. Without a defined bootstrap
contract, `workers > 1` cannot work with an idiomatic application.

**Independent Test**: Start with `workers = 2`, issue requests that echo a per-worker identifier, and observe
more than one worker answering with a fully booted container each.

**Acceptance Scenarios**:

1. **Given** `workers = 1`, **When** the server starts, **Then** it builds the application in the calling process through the same bootstrap definition as a worker would use (the extension runs no bootloader in this mode).
2. **Given** `workers > 1`, **When** a worker thread starts, **Then** the bootloader loads the autoloader, builds the container, builds the application and pipeline, and stores the handler for that worker only. Routes registered through route providers are applied by the container itself, and a `config/routes.php` is loaded only if the application has one.
3. **Given** `workers = auto` (the default is 1, so a pool is opt-in), **When** the server starts, **Then** the count resolves from available parallelism, and is reported at startup.
4. **Given** bootstrap fails in a worker, **When** the server starts, **Then** the extension logs `worker did not start: <exception>` and `start()` returns `false`; the launcher MUST translate that into a non-zero exit code.

---

### User Story 4 - Operate from the console menu (Priority: P2)

An operator starts, stops, reloads and inspects the server from `webware-console`, next to every other
Webware, Laminas and Mezzio command.

**Why this priority**: The console menu is the ecosystem's composition surface, and mezzio-swoole ships
start, stop, reload and status commands.

**Independent Test**: Install both packages, run the console, and confirm the async commands are listed
without any registration beyond the provider.

**Acceptance Scenarios**:

1. **Given** both packages installed, **When** the console menu loads, **Then** `async:start`, `async:stop`, `async:reload` and `async:status` are listed.
2. **Given** a running server, **When** `async:status` runs, **Then** it reports running with the process id, and not running otherwise.
3. **Given** a running server, **When** `async:reload` runs, **Then** workers restart with the new code and no listener closes.
4. **Given** a running server, **When** `async:stop` runs, **Then** in-flight requests finish within `shutdown_timeout` and the process exits.
5. **Given** two providers register the same command name, **When** the console loads, **Then** the console's own `DuplicateCommandException` behaviour applies. This package does nothing special.

---

### User Story 5 - Static files without touching PHP (Priority: P2)

Files under configured prefixes are served by the extension's `StaticHandler`, with the same safety
properties mezzio-swoole's static handler provides.

**Acceptance Scenarios**:

1. **Given** a mount of `/assets/` to `public/assets`, **When** the file is requested, **Then** the extension serves it with ETag and cache headers and the PHP pipeline is not invoked.
2. **Given** a request for a dotfile or a path outside the mount, **When** it arrives, **Then** it is refused or falls through to the pipeline according to the mount policy.
3. **Given** a missing file under a mount, **When** requested, **Then** the configured on-missing policy applies (fall through to Mezzio by default).

---

### User Story 6 - Development hot reload (Priority: P2)

During development, saving a PHP file under watched paths restarts workers so the next request runs new
code, with no dropped connection.

**Acceptance Scenarios**:

1. **Given** hot reload enabled with `workers > 1`, **When** a watched file changes, **Then** workers re-run the bootloader after the debounce window and the new code is served.
2. **Given** hot reload enabled with `workers = 1`, **When** the server starts, **Then** it reports that the extension supports reload in pool mode only, and states the effective behaviour.
3. **Given** production configuration, **When** the server starts, **Then** hot reload is off by default.

---

### User Story 7 - Request isolation and lifecycle events (Priority: P3)

Application authors can hook worker lifecycle with PSR-14 events and can protect request-affine services, so
long-lived state does not leak between requests.

**Acceptance Scenarios**:

1. **Given** a listener registered for the worker-start event, **When** a worker boots, **Then** it runs once per worker.
2. **Given** a shared service that implements `StatefulServiceInterface` and was obtained during a request, **When** the response has been sent, **Then** its `resetState()` has been called and it is no longer tracked for the next request (provisional, see FR-012).
3. **Given** request-scoped data stored in the extension's native `Async\request_context()`, **When** two requests run concurrently, **Then** each sees only its own data.

---

### User Story 8 - Access log (Priority: P3)

The server writes one structured access record per completed request through the extension's native log sinks,
with no PHP code in the request path.

**Acceptance Scenarios**:

1. **Given** a file sink with category `access` in the `log` settings, **When** a request completes, **Then** one access record is written, under a pool as well as with one worker.
2. **Given** runtime statistics (`getStats()`), **When** this feature ships, **Then** it is documented as not exposed by the package in v1. The call works only inside the server process, so a separate `async:status` process cannot read it. A mechanism is a follow-up.

---

### User Story 9 - Build and run the same way in Docker, Docker Compose or wslc (Priority: P2)

A contributor or an adopting developer builds the image and runs the server using plain Docker, Docker Compose,
or `wslc`, with identical results. Anyone who prefers not to use this repository's files can build their own image
from clear written requirements.

**Why this priority**: the project is developed on `wslc` (no compose command), but most adopters and the CI runners
use Docker and Docker Compose. A package that only documents one runtime fails the other half of its audience.

**Independent Test**: on a clean machine with only Docker, `docker compose up` brings up a working server from the
repository files. On a machine with only `wslc`, the documented `wslc run` commands do the same. A third reader
who builds an image from the written requirements alone gets a server that passes the smoke request.

**Acceptance Scenarios**:

1. **Given** Docker and Docker Compose, **When** the developer runs the documented compose commands, **Then** the tooling container starts, `composer install` and the unit suite run, and the server profile serves a request.
2. **Given** only `wslc`, **When** the developer runs the documented `wslc build` and `wslc run` commands, **Then** the outcome matches scenario 1. Every compose service has a written `wslc` equivalent.
3. **Given** a developer with an existing Mezzio application, **When** they read the container docs, **Then** they find a minimal Dockerfile and compose service for their own app, the list of required PHP extensions and ini settings, the stop signal, the published port, and the volume guidance.
4. **Given** the compose file, **When** it is read by `docker compose config`, **Then** it is valid, uses only features that the `wslc` desktop importer supports, and defines no host-only assumptions.

---

### Edge Cases

- A request body larger than `max_body_size`: the extension rejects it; the package does not buffer past the limit.
- A client aborts mid-request: the handler coroutine is cancelled with `AsyncCancellation` (unless `setIgnoreUserAbort()` is on). Cancellation must propagate, so cleanup `finally` blocks run and nothing catches it.
- A response body stream is large or unseekable: it is written in chunks, not read whole into memory.
- A synchronous (blocking) call inside a handler: documented as stalling a worker, with guidance to use the async-aware drivers.
- The same port is already bound: start fails with a clear message and a non-zero exit code.
- `ext-true_async_server` is missing under CLI: start fails with an actionable message naming the extension. It never fatals with a missing-class error.
- Process signals during startup, before the server runs: shutdown is clean.
- The host's entry script has been customised (Tracy timers, extra bootstrap): the package never runs the entry script. The application is built from `config/container.php` and `config/pipeline.php` (paths overridable), so customisation in `public/index.php` does not apply and the docs say so.

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: The package MUST integrate through a `ConfigProvider`, and `async:start` MUST start the server without any application code. In pool mode the starting process MUST NOT build the application. `async:start` is the only entry: there is no `RequestHandlerRunnerInterface` override, because a long running server is started by its supervisor and an alias would give `public/index.php` two different lifetimes depending on the runtime (settled 2026-12-10, research D1)
- **FR-002**: The host application MUST NOT need to implement or bind any interface from this package. `AsyncHandlerFactoryInterface` is removed.
- **FR-003**: With `workers = 1` the starting process MUST build the application through the same bootstrap definition used by workers, so single and pool mode behave identically.
- **FR-004**: The container, application and pipeline MUST be built once per worker at startup and again only on a reload, never per request (the extension runs workers as threads that share no PHP state, so each worker holds its own copy and `workers = 1` holds a single shared one). The package builds them from the standard Mezzio files: `config/container.php` and `config/pipeline.php` by default, and it MUST NOT require `config/routes.php`, because Mezzio applies every route provider listed under `config['router']['route-providers']` when the `RouteCollector` is created (`Mezzio\Router\RouteCollectorDelegator`), which is how the Webware host registers routes and which has no routes file. A `config/routes.php` is loaded after the pipeline only if it exists. Every path MUST be overridable by configuration. There is no bootstrap file and no replacement service: that was considered and rejected (clarification 2026-12-08).
- **FR-005**: The package MUST map `TrueAsync\HttpRequest` to a `ServerRequestInterface` using the extension's `getRemoteAddress()`, `getRemotePort()`, `isSecure()` and `getCookies()`. Duplicate request headers arrive already combined by the server (RFC 9110, `; ` for cookies), so each is mapped as a single value. Forwarded headers are not interpreted (see US2 scenario 3).
- **FR-006**: The package MUST map `ResponseInterface` to `TrueAsync\HttpResponse`, preserving repeated headers (`addHeader()`), reason phrase, and HEAD, 204 and 304 semantics. Small bodies of known size at or below `stream_threshold` (default 1 MiB, a setting) use the buffered mode (`setBody()` then `end()`). Bodies of unknown size or above the threshold use streamed mode (`write()`), and a body that fails mid-stream MUST call `abort()` so the client never reads it as complete. A body mode is fixed by the first body call, so the emitter picks one per response.
- **FR-007**: Handler failures MUST be turned into responses by the application's own error handling. The dispatcher MUST NOT catch `TrueAsync\HttpException` or `Async\AsyncCancellation` (a client abort or shutdown is a cancellation, and swallowing it breaks cancellation), and MUST NOT write a response of its own for a failure: anything else escaping is answered by the extension's bailout firewall, which returns 500 and keeps the worker serving.
- **FR-008**: The package MUST register `async:start`, `async:stop`, `async:reload` and `async:status` as Symfony Console commands under `Webware\Console\ConsoleInterface::class`, with factories in `Console\Container\`. Process control is a pid file plus signals, since the extension has no daemon mode or status API: `async:stop` sends `SIGTERM`, `async:reload` sends `SIGHUP` (armed by `enableReloadOnSignal()`), and `async:status` reads the pid file and checks the process. The launcher writes the pid file as JSON (pid, worker count, listeners) so the commands know the mode without loading the extension. `async:reload` MUST refuse with a clear message when the recorded worker count is 1, because the extension reloads workers only in pool mode. A stale pid file MUST be detected and reported, never trusted. Runtime statistics are not exposed by `async:status` in v1: `getStats()` works only inside the server process.
- **FR-009**: The package MUST build a validated `TrueAsync\HttpServerConfig` from the configuration under the string key `'http-server'`, held as the constant `ConfigProvider::HTTP_SERVER`, through `ServerConfigFactory`, reporting invalid configuration through a configuration exception. Validation MUST NOT require the extension. The package has no config object of its own. Package-only settings (`bootstrap`, `pid_file`, `stream_threshold`, `reset`) live in the same array under constants on `ConfigProvider`, and may later move under their own interfaces. Defaults MUST be safe for production: hot reload off, log severity `warn` (the extension has no `notice`), no environment detection. There is no separate development mode. Development behaviour is exactly `hot_reload.enabled`, `log.severity` and the application's own debug flag, each an explicit setting.
- **FR-010**: Configuration MUST expose listeners (HTTP/1, HTTP/2, HTTP/3, unix socket, TLS), workers, timeouts, limits, compression, trusted proxies, static mounts, hot reload, log sinks and severity, and the streaming threshold.
- **FR-011**: The package MUST dispatch PSR-14 events for server start, worker start, worker stop, response sent and shutdown, with listeners declared in configuration the way mezzio-swoole declares them. There is no request event: request handling is the Mezzio pipeline.
- **FR-012**: The package MUST eventually provide a request-isolation mechanism that follows the Laminas View pattern: an `Isolation\StateManager` modelled on `Laminas\View\HelperPluginManager::resetState()`, where a shared service opts in by implementing a contract with `resetState(): void` (the same method name as `Laminas\View\Helper\StatefulHelperInterface`) and the manager resets the services it knows about after that request's response and then forgets them. Owner direction 2026-12-10: a plugin manager is a container, so the contract is the seam and no `service id => method` configuration map exists; the `reset` key is removed. The manager is NOT part of v1 and is built for the first concrete service that needs it; until then the documented rule is that services stay stateless. This is PROVISIONAL (owner, 2026-12-08): no single approach is expected to fit every service, and the right seam depends on the application context and the boundary a service sits on, so the design MUST be revisited when the first real service needs it. Only the interface and its name are confirmed. The tracking mechanism and the configured `service id => method` fallback for classes that cannot implement the interface are removed: the contract is the only seam. The package MUST NOT depend on `laminas-view`, MUST NOT require any application class to implement the interface (it is an opt-in, and an application that never uses it is unaffected), and MUST document the extension's native `Async\request_context()` (no wrapper is shipped) and the hazard of resetting a service another coroutine is still using.
- **FR-013**: The package MUST support graceful shutdown on SIGTERM, SIGINT and SIGQUIT through `HttpServer::stop()`.
- **FR-014**: Access logging MUST use the extension's native access log (`setLogSinks()` with `category` `access`, OpenTelemetry attributes, all protocols, works under a pool). A PSR-3 access log is NOT built. Sinks are `stderr`, `stdout`, `file` or `syslog`. `setLogStream()` MUST NOT be used under a pool.
- **FR-015**: Logic that does not need the extension MUST be testable without it. Extension types are touched only inside adapters behind interfaces.
- **FR-016**: README and docs MUST state what the extension owns, what this package owns, Mezzio idioms that are unsafe in a long-running runtime, and the parity table against mezzio-swoole.
- **FR-017**: The repository MUST ship a `Dockerfile` and a `compose.yml` that work unchanged under Docker and Docker Compose, and under `wslc` for every service that has a written equivalent. The Dockerfile builds on a TrueAsync PHP image and adds what that image lacks (Composer, git, unzip, Mago at the pinned version), and MUST follow the preset's hardened conventions (quoting, `set -eux`, pinned versions, fail-closed checks) without deviation.
- **FR-018**: `docs/v1/containers.md` MUST give, for each compose service, the equivalent `docker run` and `wslc run` command, and MUST list the requirements for building an image without this repository's files: PHP 8.6 TrueAsync build, `true_async` and `true_async_server` extensions loaded, the required PHP extensions, opcache and Xdebug settings, the stop signal, the published port, bind-mount and volume guidance, and the container user.
- **FR-019**: `compose.yml` MUST stay inside the Compose subset the `wslc` desktop importer supports, MUST use profiles to separate the tooling service from the server service, MUST NOT require Docker-only features (such as `extra_hosts` being load-bearing or privileged mode), and MUST set `stop_signal` explicitly because the base image defaults to `SIGQUIT`.
- **FR-020**: Documentation MUST warn that the base image ships `opcache.validate_timestamps=0` and say which setting development needs for hot reload. It MUST state the measured limit: a change made on the Windows side of a `wslc` bind mount raises no event inside the container, while changes made inside the container (a Dev Container, or a native volume) do, and give the `wslc exec <container> touch <file>` and SIGHUP fallbacks.
- **FR-021**: A client disconnect that reaches Stratigility's `ErrorHandler` (as `TrueAsync\HttpException`, status 499) MUST NOT be reported to the application's error listeners as an application error, with no change to application classes. The package replaces the `ErrorHandler` service with `Http\ErrorHandler`, which builds the handler Mezzio builds, forwards `attachListener()`, answers the 499 with an empty response and reports every other throwable unchanged. Verified by `Process\ClientDisconnectTest` in both directions: with the replacement nothing is reported for a disconnect and an application error is reported once with its 500 response; with the replacement removed the 499 reaches the listeners. A delegator was rejected because Stratigility's `ErrorHandler` is `@final` and because an application's own delegator must still receive a service it can attach listeners to.
- **FR-022**: Code transferred to workers (the registered handler) MUST contain no class declarations, anonymous ones included. The extension refuses such a closure at `start()`.

### Key Entities

- **Server launcher**: configures the extension server, sets the bootloader, installs signal handling and calls `start()`. Every entry goes through it, and `async:start` is the only one.
- **Server config**: the TrueAsync `HttpServerConfig`, returned ready by `ServerConfigFactory` from the configuration under its own class name.
- **Worker bootstrap**: the definition of how a worker thread builds its container and application.
- **Container image**: the repository `Dockerfile` on a TrueAsync PHP base, plus the `compose.yml` services and the `docs/v1/containers.md` equivalents.
- **Request bridge / response emitter**: the two mappers between the extension and PSR-7.
- **Lifecycle event**: PSR-14 event for server and worker phases.
- **Stateful service**: a shared service implementing `StatefulServiceInterface`, reset after a response (provisional).

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: Starting from an unmodified Mezzio skeleton, adoption needs 0 application file edits and at most 1 composer command. Met on a real application: `mezzio-true-async` installs the package from Packagist, registers the provider in `config/config.php`, and runs under the launcher with no `http-server` configuration (evidence in T039).
- **SC-002**: A functional smoke suite shipped with the fixture apps (a routed page, a 404, a redirect, a POST with a form body, a file upload, a cookie round trip) produces the same status, headers that matter and body under the PHP built-in server and under the async server.
- **SC-003**: Throughput under a pool (`workers = auto`) is measured against the same application under one php-fpm worker. The scenario, hardware and container limits are fixed in `benchmarks/README.md` by T038 before any number is claimed, and the script ships in `benchmarks/`.
- **SC-004**: A handler that throws or hits a fatal error does not stop the server: the next request is answered (the extension's bailout firewall, shown in its own pool tests), checked by an integration test in this package.
- **SC-005**: The unit suite runs on a host without the extension, and Infection reports an MSI at or above 95.
- **SC-006**: Every mezzio-swoole feature has a recorded disposition (supported, replaced by a TrueAsync equivalent, or out of scope) in the parity table.
- **SC-007**: A reader with only Docker Compose, a reader with only `wslc`, and a reader following the written requirements each reach a served request without asking for help, and CI builds the image from the repository `Dockerfile` on every pull request.

## Assumptions

- PHP 8.6 and the TrueAsync extensions are available only in the TrueAsync image, so the server and integration suite run there. Unit tests run on any supported PHP with the extension types stubbed behind interfaces.
- `webware/webware-console` is a development dependency and a Composer `suggest`. The package registers its commands under the console's config key without a `require`, consistent with the composition doctrine. Confirmed by the owner (clarification, 2026-12-08): "hard requirement" meant the integration surface, not a `require` edge.
- `HttpServerConfig` setters cover the configuration surface in FR-010. Anything missing from the extension is out of scope.
- Swoole task workers, `Swoole\Table` and the Swoole coroutine hook are not ported. TrueAsync's native `Async\TaskGroup`, `Async\Channel` and thread pools are the replacement and are documented, not wrapped.
- WebSocket, SSE and gRPC handlers are a follow-up feature. v1 serves HTTP request handlers only.
- Sessions follow mezzio-swoole's guidance: file-based PHP sessions are not supported, and `mezzio-session-cache` or a stateless alternative is recommended.
- The existing exploratory code is not a compatibility constraint. The package is pre-release.
