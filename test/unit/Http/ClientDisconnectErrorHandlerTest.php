<?php

declare(strict_types=1);

namespace WebwareTest\Async\Http;

use Laminas\Diactoros\ResponseFactory;
use Laminas\Diactoros\ServerRequest;
use Laminas\Diactoros\Uri;
use Laminas\Stratigility\Middleware\ErrorHandler;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Throwable;
use Webware\Async\Http\ClientDisconnectErrorHandler;
use Webware\Async\Http\ClientDisconnectHandler;

#[CoversClass(ClientDisconnectErrorHandler::class)]
#[CoversClass(ClientDisconnectHandler::class)]
final class ClientDisconnectErrorHandlerTest extends TestCase
{
    #[Test]
    public function anApplicationErrorIsStillReportedToAnAttachedListener(): void
    {
        $errorHandler = $this->errorHandler();

        /** @var list<string> $reported */
        $reported = [];
        $errorHandler->attachListener(
            static function (Throwable $error) use (&$reported): void {
                $reported[] = $error->getMessage();
            },
        );

        $response = $errorHandler->process($this->request(), new ThrowingHandler());

        static::assertSame(500, $response->getStatusCode());
        static::assertSame(['The application failed.'], $reported);
    }

    #[Test]
    public function everyAttachedListenerIsReportedTo(): void
    {
        $errorHandler = $this->errorHandler();

        /** @var list<string> $reported */
        $reported = [];
        foreach (['first', 'second'] as $name) {
            $errorHandler->attachListener(
                static function () use (&$reported, $name): void {
                    $reported[] = $name;
                },
            );
        }

        $errorHandler->process($this->request(), new ThrowingHandler());

        static::assertSame(['first', 'second'], $reported);
    }

    #[Test]
    public function itReturnsTheResponseOfTheApplication(): void
    {
        $response = $this->errorHandler()->process($this->request(), new RespondingHandler());

        static::assertSame(200, $response->getStatusCode());
        static::assertSame('{"handled":true}', (string) $response->getBody());
    }

    private function errorHandler(): ClientDisconnectErrorHandler
    {
        return new ClientDisconnectErrorHandler(new ErrorHandler(new ResponseFactory()));
    }

    private function request(): ServerRequest
    {
        return new ServerRequest(
            serverParams: ['REQUEST_METHOD' => 'GET'],
            uri         : new Uri('/boom'),
        );
    }
}
