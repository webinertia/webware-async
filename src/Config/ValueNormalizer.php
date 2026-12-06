<?php

declare(strict_types=1);

namespace Webware\Async\Config;

use function is_bool;
use function is_int;
use function is_numeric;
use function is_string;

final readonly class ValueNormalizer
{
    public function bool(mixed $value, bool $default): bool
    {
        return is_bool($value) ? $value : $default;
    }

    public function int(mixed $value, int $default): int
    {
        if (is_int($value)) {
            return $value;
        }

        return is_numeric($value) ? (int) $value : $default;
    }

    public function string(mixed $value, string $default): string
    {
        return is_string($value) ? $value : $default;
    }
}
