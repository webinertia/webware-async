<?php

declare(strict_types=1);

namespace Webware\Async\Server\Container;

use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;
use Psr\Container\NotFoundExceptionInterface;
use Webware\Async\EventDispatch;
use Webware\Async\Server\TrueAsyncServerAdapter;

final readonly class ServerAdapterFactory
{
    /**
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function __invoke(ContainerInterface $container): TrueAsyncServerAdapter
    {
        return new TrueAsyncServerAdapter(EventDispatch::fromContainer($container));
    }
}
