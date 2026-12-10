<?php

declare(strict_types=1);

namespace WebwareTest\Async\Process;

use Override;
use Webware\Async\Process\SignallerInterface;

use function in_array;

/**
 * A signaller whose processes exist only because a test says so, and which records what it was asked to do.
 */
final class FakeSignaller implements SignallerInterface
{
    /** @var list<array{int, int}> */
    public array $signals = [];

    public int $livenessChecks = 0;

    /**
     * @param list<int> $running the pids that exist
     * @param int $exitAfter a signalled process stops running after this many liveness checks, or never when 0
     */
    public function __construct(
        public array $running = [],
        private readonly int $exitAfter = 0,
    ) {}

    private int $checks = 0;

    #[Override]
    public function isRunning(int $pid): bool
    {
        ++$this->livenessChecks;

        if ([] !== $this->signals && $this->exitAfter > 0 && ++$this->checks > $this->exitAfter) {
            $this->running = [];
        }

        return in_array($pid, $this->running, strict: true);
    }

    #[Override]
    public function signal(int $pid, int $signal): bool
    {
        $this->signals[] = [$pid, $signal];

        return in_array($pid, $this->running, strict: true);
    }
}
