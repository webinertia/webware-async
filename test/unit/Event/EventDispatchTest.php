<?php

declare(strict_types=1);

namespace WebwareTest\Async\Event;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;
use Psr\EventDispatcher\EventDispatcherInterface;
use RuntimeException;
use Webware\Async\Event\ResponseSentEvent;
use Webware\Async\Event\ServerStoppedEvent;
use Webware\Async\Event\WorkerStartedEvent;
use Webware\Async\EventDispatch;

#[CoversClass(EventDispatch::class)]
#[CoversClass(ResponseSentEvent::class)]
#[CoversClass(ServerStoppedEvent::class)]
#[CoversClass(WorkerStartedEvent::class)]
final class EventDispatchTest extends TestCase
{
    #[Test]
    public function dispatchesThroughTheContainerDispatcher(): void
    {
        $dispatched = [];
        $dispatcher = $this->createStub(EventDispatcherInterface::class);
        $dispatcher
            ->method('dispatch')
            ->willReturnCallback(static function (object $event) use (&$dispatched): object {
                $dispatched[] = $event;

                return $event;
            });

        $container = $this->createStub(ContainerInterface::class);
        $container->method('has')->willReturn(true);
        $container->method('get')->willReturn($dispatcher);

        EventDispatch::fromContainer($container)->dispatch(new ServerStoppedEvent(
            graceful: true,
        ));

        static::assertCount(1, $dispatched);
    }

    #[Test]
    public function doesNothingWhenTheContainerHasNoDispatcher(): void
    {
        $container = $this->createStub(ContainerInterface::class);
        $container->method('has')->willReturn(false);

        $this->expectNotToPerformAssertions();

        EventDispatch::fromContainer($container)->dispatch(new ServerStoppedEvent(
            graceful: true,
        ));
    }

    #[Test]
    public function doesNothingWhenTheDispatcherCannotBeResolved(): void
    {
        $container = $this->createStub(ContainerInterface::class);
        $container->method('has')->willReturn(true);
        $container
            ->method('get')
            ->willThrowException(new class('broken wiring') extends RuntimeException implements
                ContainerExceptionInterface {});

        $this->expectNotToPerformAssertions();

        EventDispatch::fromContainer($container)->dispatch(new ServerStoppedEvent(
            graceful: false,
        ));
    }

    #[Test]
    public function doesNothingWhenTheServiceIsNotADispatcher(): void
    {
        $container = $this->createStub(ContainerInterface::class);
        $container->method('has')->willReturn(true);
        $container->method('get')->willReturn('not a dispatcher');

        $this->expectNotToPerformAssertions();

        EventDispatch::fromContainer($container)->dispatch(new ServerStoppedEvent(
            graceful: true,
        ));
    }

    #[Test]
    public function doesNothingWithoutAContainer(): void
    {
        $this->expectNotToPerformAssertions();

        EventDispatch::fromContainer(null)->dispatch(new ServerStoppedEvent(
            graceful: true,
        ));
    }

    #[Test]
    public function theEventsCarryTheirPayload(): void
    {
        $response = new ResponseSentEvent('POST', '/form', 201, 12.5, 'worker-1');
        static::assertSame('POST', $response->getMethod());
        static::assertSame('/form', $response->getPath());
        static::assertSame(201, $response->getStatus());
        static::assertSame(12.5, $response->getDurationMs());
        static::assertSame('worker-1', $response->getWorkerId());

        static::assertSame('worker-2', new WorkerStartedEvent('worker-2')->getWorkerId());
        static::assertFalse(
            new ServerStoppedEvent(
                graceful: false,
            )->isGraceful(),
        );
    }
}
