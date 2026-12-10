<?php

declare(strict_types=1);

namespace WebwareTestIntegration\Async\Config;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use TrueAsync\HttpServerConfig;
use TrueAsync\LogSeverity;
use Webware\Async\Config\ServerConfigFactory;
use Webware\Async\ConfigProvider;
use Webware\Async\PathResolver;

use function array_replace_recursive;
use function extension_loaded;

#[CoversClass(ServerConfigFactory::class)]
final class ServerConfigFactoryTest extends TestCase
{
    #[Test]
    public function appliesExplicitSettings(): void
    {
        $config = new ServerConfigFactory()->create(
            array_replace_recursive(ConfigProvider::defaults(), [
                ConfigProvider::WORKERS         => 8,
                ConfigProvider::MAX_WORKERS     => 3,
                ConfigProvider::LISTENERS       => [['port' => 9001]],
                ConfigProvider::READ_TIMEOUT    => 12,
                ConfigProvider::MAX_CONNECTIONS => 500,
                ConfigProvider::TRUSTED_PROXIES => ['10.0.0.0/8'],
                ConfigProvider::COMPRESSION     => ['enabled' => false],
                ConfigProvider::LOG             => ['severity' => 'error'],
            ]),
            new PathResolver('/app'),
        );

        static::assertSame(3, $config->getWorkers());
        static::assertSame(12, $config->getReadTimeout());
        static::assertSame(500, $config->getMaxConnections());
        static::assertSame(['10.0.0.0/8'], $config->getTrustedProxies());
        static::assertFalse($config->isCompressionEnabled());
        static::assertSame(LogSeverity::ERROR, $config->getLogSeverity());
        static::assertSame(9001, $config->getListeners()[0]['port']);
    }

    #[Test]
    public function appliesTheDefaults(): void
    {
        $config = new ServerConfigFactory()->create(ConfigProvider::defaults(), new PathResolver('/app'));

        static::assertInstanceOf(HttpServerConfig::class, $config);
        static::assertSame(30, $config->getKeepAliveTimeout());
        static::assertSame(10, $config->getShutdownTimeout());
        static::assertSame(10_485_760, $config->getMaxBodySize());
        static::assertTrue($config->isCompressionEnabled());
        static::assertSame(LogSeverity::WARN, $config->getLogSeverity());
        static::assertCount(1, $config->getListeners());
        static::assertGreaterThanOrEqual(1, $config->getWorkers());
    }

    protected function setUp(): void
    {
        if (! extension_loaded('true_async_server')) {
            static::fail('The true_async_server extension is required for the integration suite.');
        }
    }
}
