<?php

declare(strict_types=1);

namespace Webware\Async\Runtime;

use Closure;
use Override;
use Psr\Http\Server\RequestHandlerInterface;

final readonly class TrueAsyncServerStarter implements AsyncServerStarterInterface
{
    /**
     * @param array<array-key, mixed> $config
     * @param Closure(): RequestHandlerInterface $handler
     */
    #[Override]
    public function start(array $config, Closure $handler): void
    {
        new AsyncServerInitializer($config, $handler)->start();
    }
}
