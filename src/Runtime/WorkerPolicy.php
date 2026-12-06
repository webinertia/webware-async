<?php

declare(strict_types=1);

namespace Webware\Async\Runtime;

use function Async\available_parallelism;
use function is_numeric;
use function max;

final readonly class WorkerPolicy
{
    public function resolve(mixed $workers): int
    {
        return match (true) {
            'auto' === $workers, null === $workers, 0 === $workers => max(1, available_parallelism()),
            is_numeric($workers)                                   => max(1, (int) $workers),
            default                                                => 1,
        };
    }
}
