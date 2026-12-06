<?php

declare(strict_types=1);

namespace Webware\Async\Console\Container;

use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;
use Psr\Container\NotFoundExceptionInterface;
use Symfony\Component\Console\Exception\LogicException;
use Webware\Async\Console\AsyncStartCommand;
use Webware\Async\Runtime\AsyncHandlerFactoryInterface;
use Webware\Async\Runtime\TrueAsyncServerStarter;

use function is_array;

final readonly class AsyncStartCommandFactory
{
    /**
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     * @throws LogicException
     */
    public function __invoke(ContainerInterface $container): AsyncStartCommand
    {
        /** @var mixed $config */
        $config = $container->get('config');

        $handlerFactory = $container->get(AsyncHandlerFactoryInterface::class);

        /** @var mixed $asyncConfig */
        $asyncConfig = is_array($config) ? $config['webware-async'] ?? [] : [];

        return new AsyncStartCommand(
            is_array($asyncConfig) ? $asyncConfig : [],
            $handlerFactory->handler(),
            new TrueAsyncServerStarter(),
        );
    }
}
