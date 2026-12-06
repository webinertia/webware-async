<?php

declare(strict_types=1);

namespace Webware\Async\Config;

use TrueAsync\HttpServerConfig;
use Webware\Async\Runtime\PathResolver;

use function array_filter;
use function array_map;
use function array_values;
use function is_array;
use function is_string;

final readonly class HotReloadConfigurator
{
    public function __construct(
        private PathResolver $paths,
    ) {}

    /**
     * @param array<array-key, mixed> $http
     */
    public function configure(HttpServerConfig $config, array $http): void
    {
        $hotReload = $this->arrayValue($http['hot_reload'] ?? $http['hot-reload'] ?? null);

        if (true !== ($hotReload['enabled'] ?? false)) {
            return;
        }

        $paths = $this->stringList($hotReload['paths'] ?? null);
        if ([] === $paths) {
            return;
        }

        $config->enableHotReload(
            array_map(
                fn(string $path): string => $this->paths->absolute($path),
                $paths,
            ),
            $this->stringList($hotReload['extensions'] ?? null),
            (int) ($hotReload['debounce_ms'] ?? 300),
            (int) ($hotReload['max_hold_ms'] ?? 2_000),
        );
    }

    /**
     * @return array<array-key, mixed>
     */
    private function arrayValue(mixed $value): array
    {
        return is_array($value) ? $value : [];
    }

    /**
     * @return list<string>
     */
    private function stringList(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        return array_values(array_filter($value, is_string(...)));
    }
}
