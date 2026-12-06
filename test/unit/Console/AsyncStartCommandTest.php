<?php

declare(strict_types=1);

namespace WebwareTest\Async\Console;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Http\Server\RequestHandlerInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Webware\Async\Console\AsyncStartCommand;
use Webware\Async\Runtime\AsyncServerStarterInterface;

#[CoversClass(AsyncStartCommand::class)]
final class AsyncStartCommandTest extends TestCase
{
    #[Test]
    public function startsTheServerWithTheConfiguredHandler(): void
    {
        $config         = ['http-server' => ['port' => 8080]];
        $requestHandler = $this->createStub(RequestHandlerInterface::class);
        $handler        = static fn(): RequestHandlerInterface => $requestHandler;
        $starter        = $this->createMock(AsyncServerStarterInterface::class);

        $starter
            ->expects(static::once())
            ->method('start')
            ->with($config, $handler);

        $command = new AsyncStartCommand($config, $handler, $starter);

        static::assertSame(Command::SUCCESS, new CommandTester($command)->execute([]));
        static::assertSame('async:start', $command->getName());
    }
}
