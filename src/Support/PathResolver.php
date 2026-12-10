<?php

declare(strict_types=1);

namespace Webware\Async\Support;

use function preg_match;
use function rtrim;
use function str_starts_with;

final readonly class PathResolver
{
    public function __construct(
        private string $root,
    ) {}

    public function absolute(string $path): string
    {
        if ('' === $path) {
            return $path;
        }

        if (str_starts_with($path, '/') || 1 === preg_match('/^[A-Za-z]:[\\\\\/]/', $path)) {
            return $path;
        }

        return (
            rtrim(
                string    : $this->root,
                characters: '/',
            )
                . '/'
                . $path
        );
    }
}
