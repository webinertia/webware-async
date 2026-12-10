<?php

declare(strict_types=1);

namespace WebwareTest\Async\Process;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Webware\Async\Process\PosixSignaller;

use function getmypid;

#[CoversClass(PosixSignaller::class)]
final class PosixSignallerTest extends TestCase
{
    #[Test]
    public function aProcessThatDoesNotExistIsNotRunning(): void
    {
        $signaller = new PosixSignaller();

        static::assertFalse($signaller->isRunning(2_147_483_000));
        static::assertFalse($signaller->signal(2_147_483_000, 0));
    }

    #[Test]
    public function thisProcessIsRunning(): void
    {
        $signaller = new PosixSignaller();
        $pid       = getmypid();

        static::assertIsInt($pid);
        static::assertTrue($signaller->isRunning($pid));
        static::assertTrue($signaller->signal($pid, 0));
    }
}
