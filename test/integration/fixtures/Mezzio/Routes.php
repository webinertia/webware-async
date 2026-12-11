<?php

declare(strict_types=1);

namespace WebwareTestIntegration\Async\Fixtures\Mezzio;

use Mezzio\Application;

/**
 * The routes of the fixture applications.
 */
final readonly class Routes
{
    public static function register(Application $app): void
    {
        $app->get('/ping', PingHandler::class, 'ping');
        $app->get('/slow', SlowHandler::class, 'slow');
        $app->get('/throws', ThrowingHandler::class, 'throws');
        $app->get('/fatal', FatalHandler::class, 'fatal');
        $app->get('/status', StatusHandler::class, 'status');
        $app->get('/broken-stream', BrokenStreamHandler::class, 'broken-stream');
        $app->get('/echo', EchoTokenHandler::class, 'echo');
        $app->get('/describe', RequestDescriptionHandler::class, 'describe');
        $app->post('/describe', RequestDescriptionHandler::class, 'describe-post');
        $app->get('/cookies', MultiCookieHandler::class, 'cookies');
        $app->post('/form', FormHandler::class, 'form');
        $app->get('/redirect', RedirectHandler::class, 'redirect');
        $app->get(
            '/stamped',
            [FirstStampMiddleware::class, SecondStampMiddleware::class, StampHandler::class],
            'stamped',
        );
        $app->get('/guarded', [GuardMiddleware::class, StampHandler::class], 'guarded');
        $app->get('/user/{id:\d+}', StampHandler::class, 'user');
    }
}
