<?php

declare(strict_types=1);

namespace Webware\Async\Process;

use Webware\Async\Exception\ProcessControlException;

use function sprintf;

/**
 * Whether a server is running on this host, according to its pid file and a liveness check.
 */
final readonly class RunState
{
    public function __construct(
        private PidFile $pidFile,
        private SignallerInterface $signaller,
    ) {}

    /**
     * Records this process as the running server.
     *
     * @throws ProcessControlException when another server is already running
     */
    public function claim(PidRecord $record): void
    {
        $existing = $this->current();
        if (null !== $existing) {
            throw new ProcessControlException(sprintf(
                'A server is already running with pid %d (%s). Stop it with async:stop.',
                $existing->pid,
                $this->pidFile->path,
            ));
        }

        $this->pidFile->write($record);
    }

    /**
     * The recorded server, or null when none is running. A record whose process is gone is stale and is removed.
     *
     * @throws ProcessControlException
     */
    public function current(): ?PidRecord
    {
        $record = $this->pidFile->read();
        if (null === $record) {
            return null;
        }

        if (! $this->signaller->isRunning($record->pid)) {
            $this->pidFile->remove();

            return null;
        }

        return $record;
    }

    /**
     * @throws ProcessControlException
     */
    public function release(): void
    {
        $this->pidFile->remove();
    }

    public function signal(PidRecord $record, int $signal): bool
    {
        return $this->signaller->signal($record->pid, $signal);
    }
}
