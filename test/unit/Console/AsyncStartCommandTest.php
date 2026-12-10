<?php

declare(strict_types=1);

namespace WebwareTest\Async\Console;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Tester\CommandTester;
use Webware\Async\ConfigProvider;
use Webware\Async\Console\AsyncStartCommand;
use Webware\Async\Exception\BootstrapException;
use Webware\Async\Exception\ConfigurationException;
use Webware\Async\Exception\ExtensionNotLoadedException;

#[CoversClass(AsyncStartCommand::class)]
final class AsyncStartCommandTest extends TestCase
{
    /**
     * @return iterable<string, array{array<string, string>}>
     */
    public static function invalidOptions(): iterable
    {
        yield 'workers text' => [['--workers' => 'many']];
        yield 'workers zero' => [['--workers' => '0']];
        yield 'port text' => [['--port' => 'http']];
        yield 'port zero' => [['--port' => '0']];
        yield 'port too high' => [['--port' => '65536']];
        yield 'empty host' => [['--host' => '']];
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function portLimits(): iterable
    {
        yield 'first' => ['1'];
        yield 'last' => ['65535'];
    }

    #[Test]
    #[DataProvider('portLimits')]
    public function acceptsTheFirstAndLastPort(string $port): void
    {
        $launcher = new RecordingLauncher();

        static::assertSame(0, new CommandTester(new AsyncStartCommand($launcher))->execute(['--port' => $port]));
        static::assertSame([ConfigProvider::LISTENERS => [['port' => (int) $port]]], $launcher->received);
    }

    #[Test]
    public function mapsAPortAloneToTheFirstListener(): void
    {
        $launcher = new RecordingLauncher();

        new CommandTester(new AsyncStartCommand($launcher))->execute(['--port' => '9000']);

        static::assertSame([ConfigProvider::LISTENERS => [['port' => 9000]]], $launcher->received);
    }

    #[Test]
    public function mapsOptionsToOverridesForThisRun(): void
    {
        $launcher = new RecordingLauncher();
        $tester   = new CommandTester(new AsyncStartCommand($launcher));

        $tester->execute(['--workers' => '4', '--host' => '127.0.0.1', '--port' => '9000', '--hot-reload' => true]);

        static::assertSame(
            [
                ConfigProvider::WORKERS    => 4,
                ConfigProvider::LISTENERS  => [['host' => '127.0.0.1', 'port' => 9000]],
                ConfigProvider::HOT_RELOAD => ['enabled' => true],
            ],
            $launcher->received,
        );
    }

    /**
     * @param array<string, string> $options
     */
    #[Test]
    #[DataProvider('invalidOptions')]
    public function rejectsAnInvalidOptionWithExitCodeTwoBeforeStarting(array $options): void
    {
        $launcher = new RecordingLauncher();
        $tester   = new CommandTester(new AsyncStartCommand($launcher));

        static::assertSame(AsyncStartCommand::EXIT_CONFIGURATION, $tester->execute($options));
        static::assertNotSame('', $tester->getDisplay());
        static::assertNull($launcher->received);
    }

    #[Test]
    public function reportsABootstrapFailureWithExitCodeOne(): void
    {
        $tester = new CommandTester(new AsyncStartCommand(new RecordingLauncher(0, new BootstrapException('no app'))));

        static::assertSame(AsyncStartCommand::EXIT_FAILED, $tester->execute([]));
    }

    #[Test]
    public function reportsAMissingExtensionWithExitCodeOne(): void
    {
        $tester = new CommandTester(new AsyncStartCommand(
            new RecordingLauncher(0, new ExtensionNotLoadedException('no ext')),
        ));

        static::assertSame(AsyncStartCommand::EXIT_FAILED, $tester->execute([]));
        static::assertStringContainsString('no ext', $tester->getDisplay());
    }

    #[Test]
    public function reportsConfigurationErrorsWithExitCodeTwo(): void
    {
        $tester = new CommandTester(new AsyncStartCommand(
            new RecordingLauncher(0, new ConfigurationException('bad port')),
        ));

        static::assertSame(AsyncStartCommand::EXIT_CONFIGURATION, $tester->execute([]));
        static::assertStringContainsString('bad port', $tester->getDisplay());
    }

    #[Test]
    public function returnsTheLauncherExitCode(): void
    {
        $tester = new CommandTester(new AsyncStartCommand(new RecordingLauncher(1)));

        static::assertSame(1, $tester->execute([]));
    }

    #[Test]
    public function startsWithNoOverrides(): void
    {
        $launcher = new RecordingLauncher();
        $tester   = new CommandTester(new AsyncStartCommand($launcher));

        static::assertSame(0, $tester->execute([]));
        static::assertSame([], $launcher->received);
    }
}
