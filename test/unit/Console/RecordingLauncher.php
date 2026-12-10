<?php

declare(strict_types=1);

namespace WebwareTest\Async\Console;

use Override;
use Throwable;
use Webware\Async\Launcher\LauncherInterface;

final class RecordingLauncher implements LauncherInterface
{
    /** @var array<string, mixed>|null */
    public ?array $received = null;

    public function __construct(
        private readonly int $exit = 0,
        private readonly ?Throwable $throw = null,
    ) {}

    /**
     * @throws Throwable
     */
    #[Override]
    public function launch(array $overrides = []): int
    {
        $this->received = $overrides;

        if (null !== $this->throw) {
            throw $this->throw;
        }

        return $this->exit;
    }
}
