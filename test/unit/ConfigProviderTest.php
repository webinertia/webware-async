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

        static::assertSame('0.0.0.0', $config['webware-async']['http-server']['host']);
        static::assertSame(8080, $config['webware-async']['http-server']['port']);
        static::assertSame('auto', $config['webware-async']['http-server']['workers']);
        static::assertFalse($config['webware-async']['http-server']['hot_reload']['enabled']);
        static::assertSame(
            AsyncStartCommandFactory::class,
            $config['dependencies']['factories'][AsyncStartCommand::class],
        );
    }
}
