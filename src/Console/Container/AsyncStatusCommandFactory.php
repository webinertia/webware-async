<?php

declare(strict_types=1);

namespace Webware\Async\Console\Container;

use Psl\Type;
use Psl\Type\Exception\Exception as TypeException;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;
use Psr\Container\NotFoundExceptionInterface;
use Symfony\Component\Console\Exception\ExceptionInterface as ConsoleException;
use Webware\Async\Console\AsyncStatusCommand;
use Webware\Async\Process\RunState;

final readonly class AsyncStatusCommandFactory
{
    /**
     * @throws ConsoleException
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     * @throws TypeException
     */
    public function __invoke(ContainerInterface $container): AsyncStatusCommand
    {
        return new AsyncStatusCommand(Type\instance_of(RunState::class)->assert($container->get(RunState::class)));
    }
}
