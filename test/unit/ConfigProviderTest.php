<?php

declare(strict_types=1);

namespace WebwareTest\Async;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Webware\Async\ConfigProvider;

use function array_keys;

#[CoversClass(ConfigProvider::class)]
final class ConfigProviderTest extends TestCase
{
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
    public function returnsTheDefaultsUnderTheHttpServerKey(): void
    {
        $config = new ConfigProvider()();

        static::assertSame([ConfigProvider::HTTP_SERVER], array_keys($config));
        static::assertSame(ConfigProvider::defaults(), $config[ConfigProvider::HTTP_SERVER]);
    }
}
