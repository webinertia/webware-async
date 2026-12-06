<?php

declare(strict_types=1);

namespace Webware\Async\Runtime;

use TrueAsync\HttpServer;
use TrueAsync\StaticHandler;

use function is_string;

final readonly class StaticHandlerRegistrar
{
    public function __construct(
        private PathResolver $paths,
    ) {}

    /**
     * @param list<array<array-key, mixed>> $mounts
     */
    public function register(HttpServer $server, array $mounts): void
    {
        foreach ($mounts as $mount) {
            if (! is_string($mount['prefix'] ?? null) || ! is_string($mount['root'] ?? null)) {
                continue;
            }

            $server->addStaticHandler(new StaticHandler(
                $mount['prefix'],
                $this->paths->absolute($mount['root']),
            ));
        }
    }
}
