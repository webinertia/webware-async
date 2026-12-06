<?php

declare(strict_types=1);

namespace Webware\Async\Runtime;

use Closure;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * @internal
 */
interface AsyncServerStarterInterface
{
    /**
     * @param array<array-key, mixed> $config
     * @param Closure(): RequestHandlerInterface $handler
     */
    public function start(array $config, Closure $handler): void;
}
