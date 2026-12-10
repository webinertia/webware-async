<?php

declare(strict_types=1);

namespace WebwareTest\Async;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Webware\Async\Bootstrap\Container\SkeletonWorkerBootstrapFactory;
use Webware\Async\Bootstrap\SkeletonWorkerBootstrap;
use Webware\Async\ConfigProvider;
use Webware\Async\Console\AsyncStartCommand;
use Webware\Async\Console\Container\AsyncStartCommandFactory;
use Webware\Async\Launcher\Container\ServerLauncherFactory;
use Webware\Async\Launcher\ServerLauncher;
use Webware\Async\Server\ServerAdapterInterface;
use Webware\Async\Server\TrueAsyncServerAdapter;
use Webware\Console\ConsoleInterface;

#[CoversClass(ConfigProvider::class)]
final class ConfigProviderTest extends TestCase
{
    #[Test]
    public function defaultsAreExactlyTheDocumentedValues(): void
    {
        static::assertSame(
            [
                'listeners'          => [['host' => '0.0.0.0', 'port' => 8080, 'protocol' => 'http1', 'tls' => false]],
                'workers'            => 'auto',
                'max_workers'        => null,
                'keep_alive_timeout' => 30,
                'read_timeout'       => null,
                'write_timeout'      => null,
                'shutdown_timeout'   => 10,
                'max_body_size'      => 10_485_760,
                'max_connections'    => null,
                'max_inflight_requests'  => null,
                'backpressure_target_ms' => 20,
                'compression'            => ['enabled' => true],
                'trusted_proxies'        => [],
                'tls'                    => null,
                'static'                 => [],
                'hot_reload'             => [
                    'enabled'     => false,
                    'paths'       => [],
                    'extensions'  => ['php'],
                    'debounce_ms' => 300,
                    'max_hold_ms' => 2000,
                ],
                'stream_threshold'       => 1_048_576,
                'bootstrap' => ['autoload' => null, 'container' => null, 'pipeline' => null, 'routes' => null],
                'pid_file'  => 'data/async/server.pid',
                'reset'     => [],
                'log'       => ['severity' => 'warn', 'sinks' => [['type' => 'stderr', 'format' => 'pretty']]],
            ],
            ConfigProvider::defaults(),
        );
    }

    #[Test]
    public function defaultsAreSafeForProduction(): void
    {
        $defaults = ConfigProvider::defaults();

        static::assertSame(ConfigProvider::WORKERS_AUTO, $defaults[ConfigProvider::WORKERS]);
        static::assertFalse($defaults[ConfigProvider::HOT_RELOAD]['enabled']);
        static::assertSame('warn', $defaults[ConfigProvider::LOG]['severity']);
        static::assertSame(
            [['host' => '0.0.0.0', 'port' => 8080, 'protocol' => 'http1', 'tls' => false]],
            $defaults[ConfigProvider::LISTENERS],
        );
    }

    #[Test]
    public function registersTheServicesOnTheCommandLine(): void
    {
        $provider = new ConfigProvider();
        $config   = $provider();

        static::assertSame($provider->dependencies(), $config['dependencies']);
        static::assertSame(
            TrueAsyncServerAdapter::class,
            $config['dependencies']['invokables'][ServerAdapterInterface::class],
        );
        static::assertSame(
            [
                ServerLauncher::class          => ServerLauncherFactory::class,
                SkeletonWorkerBootstrap::class => SkeletonWorkerBootstrapFactory::class,
                AsyncStartCommand::class       => AsyncStartCommandFactory::class,
            ],
            $config['dependencies']['factories'],
        );
    }

    #[Test]
    public function registersTheStartCommandWithTheConsole(): void
    {
        $config = new ConfigProvider()();

        static::assertSame(
            ['commands' => ['async:start' => AsyncStartCommand::class]],
            $config[ConsoleInterface::class],
        );
    }

    #[Test]
    public function returnsTheDefaultsUnderTheHttpServerKey(): void
    {
        $config = new ConfigProvider()();

        static::assertSame(ConfigProvider::defaults(), $config[ConfigProvider::HTTP_SERVER]);
    }
}
