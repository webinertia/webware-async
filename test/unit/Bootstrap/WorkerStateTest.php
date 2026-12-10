<?php

declare(strict_types=1);

namespace WebwareTest\Async\Bootstrap;

use Laminas\Diactoros\Response\TextResponse;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Webware\Async\Bootstrap\WorkerState;
use Webware\Async\Exception\BootstrapException;

#[CoversClass(WorkerState::class)]
final class WorkerStateTest extends TestCase
{
    #[Test]
    public function handlerFailsBeforeBootstrap(): void
    {
        $this->expectException(BootstrapException::class);

        WorkerState::handler();
    }

    #[Test]
    public function holdsTheApplicationAndContainerUntilCleared(): void
    {
        $handler = new class implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return new TextResponse('x');
            }
        };
        $container = $this->createStub(ContainerInterface::class);

        WorkerState::set($handler, $container);

        static::assertSame($handler, WorkerState::handler());
        static::assertSame($container, WorkerState::container());

        WorkerState::clear();

        static::assertNull(WorkerState::container());
    }

    protected function tearDown(): void
    {
        WorkerState::clear();
    }
}
