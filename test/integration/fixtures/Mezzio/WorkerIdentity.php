<?php

declare(strict_types=1);

namespace WebwareTestIntegration\Async\Fixtures\Mezzio;

use function bin2hex;
use function random_bytes;

/**
 * Identifies the container, and therefore the worker, that built it: every worker builds its own container.
 */
final readonly class WorkerIdentity
{
    public string $id;

    public function __construct()
    {
        $this->id = bin2hex(random_bytes(
            length: 4,
        ));
    }
}
