<?php

declare(strict_types=1);

namespace Webware\Async\Http;

use Throwable;
use TrueAsync\HttpRequest;
use TrueAsync\HttpResponse;
use Webware\Async\Runtime\WorkerRuntime;

use function error_log;
use function sprintf;

final readonly class RequestHandlerBridge
{
    public function __construct(
        private PsrRequestFactory $requestFactory,
        private PsrResponseEmitter $responseEmitter,
        private bool $debug = false,
    ) {}

    public function handle(HttpRequest $request, HttpResponse $response): void
    {
        try {
            $request->awaitBody();

            $psrRequest  = $this->requestFactory->create($request);
            $psrResponse = WorkerRuntime::handler()->handle($psrRequest);

            $this->responseEmitter->emit(
                $psrResponse,
                $response,
                $request->getMethod(),
            );
        } catch (Throwable $exception) {
            error_log(sprintf(
                'webware-async request failed: %s: %s',
                $exception::class,
                $exception->getMessage(),
            ));

            if ($response->isHeadersSent()) {
                return;
            }

            $response
                ->setStatusCode(500)
                ->setHeader('Content-Type', 'text/plain; charset=utf-8')
                ->end(
                    $this->debug
                        ? sprintf(
                            "%s: %s\n%s:%d",
                            $exception::class,
                            $exception->getMessage(),
                            $exception->getFile(),
                            $exception->getLine(),
                        ) : 'Internal Server Error',
                );
        }
    }
}
