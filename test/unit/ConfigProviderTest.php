<?php

declare(strict_types=1);

namespace WebwareTest\Async;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Webware\Async\ConfigProvider;
use Webware\Async\Console\AsyncStartCommand;
use Webware\Async\Console\Container\AsyncStartCommandFactory;

#[CoversClass(ConfigProvider::class)]
final class ConfigProviderTest extends TestCase
{
    #[Test]
    public function providesTheAsyncServerDefaults(): void
    {
        $config = new ConfigProvider()();

        static::assertSame(
            [
                'host'                   => '0.0.0.0',
                'port'                   => 8080,
                'workers'                => 'auto',
                'scheme'                 => 'http',
                'keep_alive_timeout'     => 30,
                'shutdown_timeout'       => 10,
                'max_body_size'          => 10_485_760,
                'backpressure_target_ms' => 20,
                'hot_reload'             => [
                    'enabled'     => false,
                    'paths'       => ['src', 'config'],
                    'extensions'  => ['php'],
                    'debounce_ms' => 300,
                    'max_hold_ms' => 2_000,
                ],
                'static'                 => [],
            ],
            $config['webware-async']['http-server'],
        );
        static::assertSame(
            AsyncStartCommandFactory::class,
            $config['dependencies']['factories'][AsyncStartCommand::class],
        );
    }

    #[Test]
    public function exposesTheDefaultsAndDependenciesPublicly(): void
    {
        $provider = new ConfigProvider();
        $config   = $provider();

        static::assertSame($config['webware-async'], $provider->getDefaultConfig());
        static::assertSame($config['dependencies'], $provider->getDependencies());
    }
}
