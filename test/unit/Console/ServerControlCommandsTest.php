<?php

declare(strict_types=1);

namespace WebwareTest\Async\Console;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Tester\CommandTester;
use Webware\Async\Console\AsyncReloadCommand;
use Webware\Async\Console\AsyncStatusCommand;
use Webware\Async\Console\AsyncStopCommand;
use Webware\Async\Process\PidFile;
use Webware\Async\Process\PidRecord;
use Webware\Async\Process\RunState;
use WebwareTest\Async\Process\FakeSignaller;

use function is_dir;
use function is_file;
use function microtime;
use function rmdir;
use function sys_get_temp_dir;
use function uniqid;
use function unlink;

use const SIGHUP;
use const SIGTERM;

#[CoversClass(AsyncStopCommand::class)]
#[CoversClass(AsyncReloadCommand::class)]
#[CoversClass(AsyncStatusCommand::class)]
final class ServerControlCommandsTest extends TestCase
{
    private string $dir;

    private PidFile $pidFile;

    /**
     * @return iterable<string, array{array<string, string>}>
     */
    public static function invalidTimeouts(): iterable
    {
        yield 'text' => [['--timeout' => 'soon']];
        yield 'zero' => [['--timeout' => '0']];
    }

    #[Test]
    public function reloadRefusesASingleWorker(): void
    {
        $signaller = $this->serverRunning(
            pid      : 61,
            workers  : 1,
            exitAfter: 0,
        );

        $tester = new CommandTester(new AsyncReloadCommand(new RunState($this->pidFile, $signaller)));

        static::assertSame(AsyncReloadCommand::EXIT_SINGLE_WORKER, $tester->execute([]));
        static::assertSame([], $signaller->signals);
        static::assertStringContainsString('reloads only a worker pool', $tester->getDisplay());
    }

    #[Test]
    public function reloadReportsAServerThatIsNotRunning(): void
    {
        $tester = new CommandTester(new AsyncReloadCommand(new RunState($this->pidFile, new FakeSignaller())));

        static::assertSame(AsyncReloadCommand::EXIT_NOT_RUNNING, $tester->execute([]));
        static::assertStringContainsString('not running', $tester->getDisplay());
    }

    #[Test]
    public function reloadSignalsAPool(): void
    {
        $signaller = $this->serverRunning(
            pid      : 60,
            workers  : 4,
            exitAfter: 0,
        );

        $tester = new CommandTester(new AsyncReloadCommand(new RunState($this->pidFile, $signaller)));

        static::assertSame(0, $tester->execute([]));
        static::assertSame([[60, SIGHUP]], $signaller->signals);
        static::assertStringContainsString('reload its 4 workers', $tester->getDisplay());
    }

    #[Test]
    public function statusDescribesARunningServer(): void
    {
        $signaller = $this->serverRunning(
            pid      : 70,
            workers  : 3,
            exitAfter: 0,
        );

        $tester = new CommandTester(new AsyncStatusCommand(new RunState($this->pidFile, $signaller)));

        static::assertSame(0, $tester->execute([]));
        static::assertStringContainsString('running (pid 70)', $tester->getDisplay());
        static::assertStringContainsString('Workers:   3', $tester->getDisplay());
        static::assertStringContainsString('Listeners: 0.0.0.0:8080, unix:/tmp/a.sock', $tester->getDisplay());
    }

    #[Test]
    public function statusNamesTheSingleWorkerMode(): void
    {
        $signaller = $this->serverRunning(
            pid      : 71,
            workers  : 1,
            exitAfter: 0,
        );

        $tester = new CommandTester(new AsyncStatusCommand(new RunState($this->pidFile, $signaller)));
        $tester->execute([]);

        static::assertStringContainsString('(coroutines in one process)', $tester->getDisplay());
    }

    #[Test]
    public function statusReportsAServerThatIsNotRunning(): void
    {
        $tester = new CommandTester(new AsyncStatusCommand(new RunState($this->pidFile, new FakeSignaller())));

        static::assertSame(AsyncStatusCommand::EXIT_NOT_RUNNING, $tester->execute([]));
        static::assertStringContainsString('not running', $tester->getDisplay());
    }

    #[Test]
    public function stopGivesUpAfterTheTimeout(): void
    {
        $signaller = $this->serverRunning(
            pid      : 51,
            workers  : 1,
            exitAfter: 0,
        );

        $tester = new CommandTester(new AsyncStopCommand(new RunState($this->pidFile, $signaller)));

        $start = microtime(true);
        static::assertSame(AsyncStopCommand::EXIT_TIMEOUT, $tester->execute(['--timeout' => '1']));
        static::assertGreaterThanOrEqual(0.9, microtime(true) - $start, 'It must poll for the whole timeout.');
        static::assertStringContainsString('did not exit within 1 seconds', $tester->getDisplay());
        // One check to find the server, then one per 100 ms poll for one second.
        static::assertSame(11, $signaller->livenessChecks);
    }

    /**
     * @param array<string, string> $options
     */
    #[Test]
    #[DataProvider('invalidTimeouts')]
    public function stopRejectsAnInvalidTimeout(array $options): void
    {
        $signaller = $this->serverRunning(
            pid      : 52,
            workers  : 1,
            exitAfter: 0,
        );

        $tester = new CommandTester(new AsyncStopCommand(new RunState($this->pidFile, $signaller)));

        static::assertSame(1, $tester->execute($options));
        static::assertSame([], $signaller->signals);
        static::assertStringContainsString('--timeout option must be a positive integer', $tester->getDisplay());
    }

    #[Test]
    public function stopReportsAServerThatIsNotRunning(): void
    {
        $tester = new CommandTester(new AsyncStopCommand(new RunState($this->pidFile, new FakeSignaller())));

        static::assertSame(AsyncStopCommand::EXIT_NOT_RUNNING, $tester->execute([]));
        static::assertStringContainsString('not running', $tester->getDisplay());
    }

    #[Test]
    public function stopSignalsTheServerAndWaitsForItToExit(): void
    {
        $signaller = $this->serverRunning(
            pid      : 50,
            workers  : 2,
            exitAfter: 2,
        );

        $tester = new CommandTester(new AsyncStopCommand(new RunState($this->pidFile, $signaller)));

        static::assertSame(0, $tester->execute([]));
        static::assertSame([[50, SIGTERM]], $signaller->signals);
        static::assertStringContainsString('Stopped the server (pid 50)', $tester->getDisplay());
    }

    protected function setUp(): void
    {
        $this->dir     = sys_get_temp_dir() . '/webware-async-cmd-' . uniqid();
        $this->pidFile = new PidFile("{$this->dir}/server.pid");
    }

    protected function tearDown(): void
    {
        if (is_file("{$this->dir}/server.pid")) {
            unlink("{$this->dir}/server.pid");
        }

        if (is_dir($this->dir)) {
            rmdir($this->dir);
        }
    }

    private function serverRunning(int $pid, int $workers, int $exitAfter): FakeSignaller
    {
        $this->pidFile->write(new PidRecord($pid, $workers, ['0.0.0.0:8080', 'unix:/tmp/a.sock']));

        return new FakeSignaller(
            running  : [$pid],
            exitAfter: $exitAfter,
        );
    }
}
