# Events

The package dispatches PSR-14 events through `webware-event`, so an application can hook the server lifecycle without
touching the package.

| Event | When | Accessors |
|---|---|---|
| `ServerStartEvent` | before the server starts accepting | `getConfig()` |
| `WorkerStartedEvent` | after a worker built its application | `getWorkerId()` |
| `ResponseSentEvent` | after a response is emitted | `getWorkerId()`, `getMethod()`, `getPath()`, `getStatus()`, `getDurationMs()` |
| `ServerStoppedEvent` | after the server stopped | `isGraceful()` |

`ServerStartEvent` carries the `TrueAsync\HttpServerConfig` the server was started with, which is the resolved
configuration after defaults and command line overrides.

## Wiring

The package dispatches only when the container resolves a `Psr\EventDispatcher\EventDispatcherInterface`. Each worker
resolves the dispatcher of its own container, so a worker never dispatches through another worker's dispatcher.

`webware-event` aliases `Phly\EventDispatcher\EventDispatcher` but does not provide a factory for it, because how a
dispatcher is built is the application's choice. Register one:

```php
use Phly\EventDispatcher\EventDispatcher;
use Psr\EventDispatcher\EventDispatcherInterface;

'dependencies' => [
    'factories' => [
        EventDispatcher::class => YourDispatcherFactory::class,
    ],
    'aliases' => [
        EventDispatcherInterface::class => EventDispatcher::class,
    ],
],
```

Listeners come from the `webware-event` `listeners` key:

```php
'listeners' => [
    ResponseSentEvent::class  => [AccessLogListener::class],
    WorkerStartedEvent::class => [WarmCacheListener::class],
],
```

They are resolved lazily, so a listener that builds something expensive costs nothing until its event fires.

## Why not the access log

The extension writes the access log itself, natively, with OpenTelemetry attributes. `ResponseSentEvent` exists for
application logging and metrics; it is not a replacement for the access log and does not try to be.
