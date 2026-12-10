<?php

declare(strict_types=1);

namespace Webware\Async\Console\Container;

use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;
use Psr\Container\NotFoundExceptionInterface;
use Symfony\Component\Console\Exception\ExceptionInterface as ConsoleException;
use Webware\Async\Console\AsyncStartCommand;
use Webware\Async\Launcher\ServerLauncher;

final readonly class AsyncStartCommandFactory
{
    /**
     * @throws ConsoleException
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function __invoke(ContainerInterface $container): AsyncStartCommand
    {
        return new AsyncStartCommand($container->get(ServerLauncher::class));
    }
}
