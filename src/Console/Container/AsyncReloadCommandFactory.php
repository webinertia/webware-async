<?php

declare(strict_types=1);

namespace Webware\Async\Console\Container;

use Psl\Type;
use Psl\Type\Exception\Exception as TypeException;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;
use Psr\Container\NotFoundExceptionInterface;
use Symfony\Component\Console\Exception\ExceptionInterface as ConsoleException;
use Webware\Async\Console\AsyncReloadCommand;
use Webware\Async\Process\RunState;

final readonly class AsyncReloadCommandFactory
{
    /**
     * @throws ConsoleException
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     * @throws TypeException
     */
    public function __invoke(ContainerInterface $container): AsyncReloadCommand
    {
        return new AsyncReloadCommand(Type\instance_of(RunState::class)->assert($container->get(RunState::class)));
    }
}
