# Errors and client disconnects

## A handler that fails

The dispatcher has no `try` of its own. It does not catch `HttpException`, it does not catch `AsyncCancellation`, and it
does not write a response for a failure. Anything that escapes the pipeline is answered by the extension, which returns
500 and keeps the worker serving. The next request is served normally.

That is deliberate: a catch-all in the bridge would hide the difference between an application error and a transport
cancellation, and it would turn a cancelled request into a written response nobody asked for.

An application that wants its own error pages keeps using Mezzio's `ErrorHandler`, which is the outermost middleware of
a normal Mezzio pipeline. It produces the response; the bridge only writes it.

## Client disconnects

When a client disconnects, the extension cancels the handler coroutine with `TrueAsync\HttpException` carrying status
499. Stratigility's `ErrorHandler` catches every throwable, so without help a disconnect would be reported to the
application's error listeners, where it looks like a bug: error rates rise, alerting fires, and nothing is wrong with
the code.

The package replaces the `ErrorHandler` service with `Http\ClientDisconnectErrorHandler`. It:

- builds the error handler Mezzio builds, with the application's response generator when one is registered;
- forwards `attachListener()` to that handler, so listeners attach exactly as before;
- answers a 499 disconnect itself with an empty response, so the listeners never see it;
- rethrows every other throwable, so ordinary errors are reported once, with the application's own error response.

The visible behaviour for a real error does not change.

### The one application change to know about

Because the service is replaced rather than decorated, a delegator on the error handler must accept the PSR-15
middleware contract instead of Stratigility's class:

```php
use Psr\Http\Server\MiddlewareInterface;

public function __invoke(ContainerInterface $container, string $name, callable $callback): MiddlewareInterface
{
    $errorHandler = $callback();
    $errorHandler->attachListener($container->get(AccessErrorListener::class));

    return $errorHandler;
}
```

Mezzio's own `LoggingErrorListenerDelegatorFactory` example returns `Laminas\Stratigility\Middleware\ErrorHandler`.
Relax that return type to `MiddlewareInterface` and the delegator keeps working. Nothing else needs to change.

## 499 and the worker

A disconnect cancels only the request's coroutine. The worker keeps serving: other requests on that worker are
unaffected, and the connection that went away is freed.
