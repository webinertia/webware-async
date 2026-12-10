<?php

declare(strict_types=1);

namespace WebwareTest\Async\Process;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Webware\Async\Exception\ProcessControlException;
use Webware\Async\Process\PidFile;
use Webware\Async\Process\PidRecord;
use Webware\Async\Process\RunState;

use function is_dir;
use function is_file;
use function rmdir;
use function sys_get_temp_dir;
use function uniqid;
use function unlink;

use const SIGHUP;

#[CoversClass(RunState::class)]
final class RunStateTest extends TestCase
{
    private string $dir;

    private PidFile $pidFile;

    #[Test]
    public function claimRefusesWhenAnotherServerIsRunning(): void
    {
        $this->pidFile->write(new PidRecord(
            pid      : 30,
            workers  : 1,
            listeners: [],
        ));
        $state = new RunState(
            $this->pidFile,
            new FakeSignaller(
                running: [30],
            ),
        );

        $this->expectException(ProcessControlException::class);
        $this->expectExceptionMessage('already running with pid 30');

        $state->claim(new PidRecord(
            pid      : 31,
            workers  : 1,
            listeners: [],
        ));
    }

    #[Test]
    public function claimReplacesAStaleRecord(): void
    {
        $this->pidFile->write(new PidRecord(
            pid      : 30,
            workers  : 1,
            listeners: [],
        ));

        new RunState(
            $this->pidFile,
            new FakeSignaller(
                running: [],
            ),
        )->claim(new PidRecord(
            pid      : 31,
            workers  : 1,
            listeners: [],
        ));

        static::assertSame(31, $this->pidFile->read()?->pid);
    }

    #[Test]
    public function claimWritesTheRecordAndReleaseRemovesIt(): void
    {
        $state = new RunState($this->pidFile, new FakeSignaller());

        $state->claim(new PidRecord(
            pid      : 20,
            workers  : 1,
            listeners: ['0.0.0.0:8080'],
        ));
        static::assertSame(20, $this->pidFile->read()?->pid);

        $state->release();
        static::assertNull($this->pidFile->read());
    }

    #[Test]
    public function removesAStaleRecordWhoseProcessIsGone(): void
    {
        $this->pidFile->write(new PidRecord(
            pid      : 10,
            workers  : 1,
            listeners: [],
        ));

        static::assertNull(
            new RunState(
                $this->pidFile,
                new FakeSignaller(
                    running: [],
                ),
            )->current(),
        );
        static::assertNull($this->pidFile->read());
    }

    #[Test]
    public function reportsNothingWhenThereIsNoPidFile(): void
    {
        static::assertNull(new RunState($this->pidFile, new FakeSignaller())->current());
    }

    #[Test]
    public function returnsTheRecordOfAProcessThatIsRunning(): void
    {
        $this->pidFile->write(new PidRecord(
            pid      : 10,
            workers  : 2,
            listeners: ['0.0.0.0:8080'],
        ));

        $record = new RunState(
            $this->pidFile,
            new FakeSignaller(
                running: [10],
            ),
        )->current();

        static::assertSame(10, $record?->pid);
    }

    #[Test]
    public function signalsTheRecordedProcess(): void
    {
        $signaller = new FakeSignaller(
            running: [40],
        );

        $sent = new RunState($this->pidFile, $signaller)->signal(new PidRecord(
            pid      : 40,
            workers  : 1,
            listeners: [],
        ), SIGHUP);

        static::assertTrue($sent);
        static::assertSame([[40, SIGHUP]], $signaller->signals);
    }

    protected function setUp(): void
    {
        $this->dir     = sys_get_temp_dir() . '/webware-async-run-' . uniqid();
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
}
