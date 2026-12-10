<?php

declare(strict_types=1);

namespace Webware\Async\Http;

use Throwable;
use TrueAsync\HttpRequest;
use TrueAsync\HttpResponse;
use Webware\Async\Bootstrap\WorkerState;
use Webware\Async\Event\ResponseSentEvent;
use Webware\Async\EventDispatch;

use function hrtime;

/**
 * The handler registered with the extension server.
 *
 * It has no try of its own: a failure is left to the extension, which answers 500 and keeps serving, and a client
 * disconnect (HttpException) or cancellation must reach the extension untouched. It declares no classes, because the
 * handler is copied into worker threads and closures with class declarations are rejected there.
 */
final readonly class RequestDispatcher
{
    public function __construct(
        private RequestFactory $requests = new RequestFactory(),
        private ResponseEmitter $emitter = new ResponseEmitter(),
    ) {}

    /**
     * @throws Throwable
     */
    public function handle(HttpRequest $request, HttpResponse $response): void
    {
        $psr   = $this->requests->create($request);
        $start = hrtime(true);

        $result = WorkerState::handler()->handle($psr);
        $this->emitter->emit($result, $response, $psr->getMethod());

        EventDispatch::fromContainer(WorkerState::container())->dispatch(new ResponseSentEvent(
            method    : $psr->getMethod(),
            path      : $psr->getUri()->getPath(),
            status    : $result->getStatusCode(),
            durationMs: (hrtime(true) - $start) / 1_000_000,
            workerId  : WorkerState::id(),
        ));
    }
}
