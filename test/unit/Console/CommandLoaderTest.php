<?php

declare(strict_types=1);

namespace WebwareTest\Async\Console;

use Laminas\ServiceManager\ServiceManager;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Webware\Async\ConfigProvider;
use Webware\Console\Container\CommandLoaderFactory;
use Webware\Console\Exception\DuplicateCommandException;

/**
 * The commands reach the Webware console through the configuration alone, which is the registration contract.
 */
#[CoversClass(ConfigProvider::class)]
final class CommandLoaderTest extends TestCase
{
    #[Test]
    public function aCommandNameCollisionIsReported(): void
    {
        $this->expectException(DuplicateCommandException::class);
        $this->expectExceptionMessage('Duplicate command name "async:start".');

        $config                = new ConfigProvider()();
        $config['laminas-cli'] = ['commands' => ['async:start' => 'Other']];

        new CommandLoaderFactory()($this->container($config));
    }

    #[Test]
    public function theWebwareConsoleListsEveryCommandWithoutExtraRegistration(): void
    {
        $loader = new CommandLoaderFactory()($this->container(new ConfigProvider()()));

        static::assertSame(
            ['async:start', 'async:stop', 'async:reload', 'async:status'],
            $loader->getNames(),
        );
    }

    /**
     * @param array<string, mixed> $config
     */
    private function container(array $config): ServiceManager
    {
        $container = new ServiceManager();
        $container->setService('config', $config);

        return $container;
    }
}
