# Contract: Events, isolation and extension points

## PSR-14 lifecycle events

Declared in `webware-event`'s own configuration, whose key and shape are read in T031. Shown here only as an
illustration of the shape and subject to that:

```php
// illustrative, not the final key
[
    \Webware\Async\Event\WorkerStartEvent::class => [
        \App\Listener\WarmCacheListener::class,
    ],
],
```

- Listener entries are service ids resolved lazily from the container of the thread that dispatches.
- `ServerStartEvent` and `ServerShutdownEvent` dispatch in the main thread. `WorkerStartEvent`,
  `WorkerStopEvent` and `ResponseSentEvent` dispatch in the worker, using that worker's container.
- PSR-14 dispatching is provided by `webware/webware-event`, a `require` of this package (owner decision 2026-12-08).
  Events are dispatched through its dispatcher and listeners are registered the way it registers them. This package
  ships no dispatcher of its own. How `webware-event` registers listeners and works inside a worker thread is to be
  read from that package during T031.
- Listeners and events follow the guard: `Event\` and `Listener\` only.

## Request isolation

Follows the Laminas View pattern: `Laminas\View\Helper\StatefulHelperInterface` declares `resetState(): void`,
`HelperPluginManager` remembers each stateful helper it hands out (an `instanceof` check on `get()`), and
`resetState()` resets only those and clears the list at the end of a render. This package applies the same idea to
a request, using the same method name so one class can implement both interfaces.

```php
interface StatefulServiceInterface
{
    public function resetState(): void;
}
```

- A shared service that implements `StatefulServiceInterface` and was obtained during a request is reset after that
  request's response is emitted, then forgotten, mirroring `HelperPluginManager::resetState()`.
- For a class that cannot implement the interface (a vendor class), a `ConfigProvider::HTTP_SERVER => [ConfigProvider::RESET => ...]` map of
  `service id => method name` is the PROVISIONAL fallback (method defaults to `resetState`). It is not confirmed and
  may be dropped or reshaped when the first real service shows the right seam.
- Laminas View helpers need nothing: `View::render()` already calls the helper plugin manager's `resetState()`.
- Request-affine data goes in the extension's `Async\request_context()`, shared across the request's coroutine
  tree. Two concurrent requests never observe each other's keys. It returns `null` if `setRequestScope(false)`
  is used, so this package never disables request scope.
- Resetting a service that another coroutine is still using is a known hazard: the Laminas pattern is safe because a
  render does not suspend, and a request that suspends mid-pipeline can interleave with another. The README tells
  developers to prefer `request_context()` or per-request objects, and to treat reset as a migration aid.
- The package does not depend on `laminas-view`. How instances are tracked (a `laminas-servicemanager` initializer,
  with the configured list as the fallback for other containers) is decided in the plan.

## Worker bootstrap

An internal seam, not an application extension point. It exists so the launcher and the tests can build the handler
without the extension.

```php
interface WorkerBootstrapInterface
{
    public function boot(): RequestHandlerInterface;
}
```

- The one implementation follows the standard Mezzio files and is built from plain settings, not from the
  host container, because the host container does not exist in the worker yet. It runs once per worker at startup and
  on reload, never per request.
- Applications do not replace it. They change the file paths under `ConfigProvider::HTTP_SERVER` => `ConfigProvider::BOOTSTRAP` if their
  layout differs (clarification 2026-12-08, option A).

## Not a contract

The extension types are not part of this package's public API. Applications never receive a `HttpRequest` or
`HttpResponse`. They receive PSR-7.
