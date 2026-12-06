<?php

declare(strict_types=1);

namespace WebwareTest\Async\Runtime;

use LogicException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Http\Server\RequestHandlerInterface;
use Webware\Async\Runtime\WorkerRuntime;

#[CoversClass(WorkerRuntime::class)]
final class WorkerRuntimeTest extends TestCase
{
    #[Test]
    public function reportsAMissingWorkerHandler(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('The worker application handler has not been initialized.');

        WorkerRuntime::handler();
    }

    #[Test]
    public function storesTheHandlerBuiltForTheCurrentWorker(): void
    {
        $handler = $this->createStub(RequestHandlerInterface::class);

        WorkerRuntime::set($handler);

        static::assertSame($handler, WorkerRuntime::handler());
    }

    protected function tearDown(): void
    {
        WorkerRuntime::clear();
    }
}
