<?php

declare(strict_types=1);

namespace Webware\Async\Runtime;

use Closure;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Host applications implement this to supply the per-worker request handler.
 *
 * @api
 */
interface AsyncHandlerFactoryInterface
{
    /**
     * @return Closure(): RequestHandlerInterface
     */
    public function handler(): Closure;
}
