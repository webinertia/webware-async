<?php

declare(strict_types=1);

namespace WebwareTest\Async\Console\Container;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\Http\Server\RequestHandlerInterface;
use ReflectionProperty;
use Webware\Async\Console\AsyncStartCommand;
use Webware\Async\Console\Container\AsyncStartCommandFactory;
use Webware\Async\Runtime\AsyncHandlerFactoryInterface;

#[CoversClass(AsyncStartCommandFactory::class)]
#[CoversClass(AsyncStartCommand::class)]
final class AsyncStartCommandFactoryTest extends TestCase
{
    #[Test]
    public function buildsTheCommandFromConfigAndTheHandlerFactory(): void
    {
        $config         = ['webware-async' => ['http-server' => ['port' => 8080]]];
        $requestHandler = $this->createStub(RequestHandlerInterface::class);
        $handler        = static fn(): RequestHandlerInterface => $requestHandler;
        $handlerFactory = $this->createStub(AsyncHandlerFactoryInterface::class);

        $handlerFactory
            ->method('handler')
            ->willReturn($handler);

        $container = $this->createStub(ContainerInterface::class);
        $container
            ->method('get')
            ->willReturnMap([
                ['config',                            $config],
                [AsyncHandlerFactoryInterface::class, $handlerFactory],
            ]);

        $command = new AsyncStartCommandFactory()($container);

        static::assertSame('async:start', $command->getName());

        $asyncConfig = new ReflectionProperty(AsyncStartCommand::class, 'asyncConfig');

        static::assertSame(['http-server' => ['port' => 8080]], $asyncConfig->getValue($command));
    }
}
