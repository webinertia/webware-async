<?php

declare(strict_types=1);

namespace Webware\Async\Process\Container;

use Psl\Type;
use Psl\Type\Exception\Exception as TypeException;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;
use Psr\Container\NotFoundExceptionInterface;
use Webware\Async\Process\PidFile;
use Webware\Async\Process\RunState;
use Webware\Async\Process\SignallerInterface;

final readonly class RunStateFactory
{
    /**
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     * @throws TypeException
     */
    public function __invoke(ContainerInterface $container): RunState
    {
        return new RunState(
            Type\instance_of(PidFile::class)->assert($container->get(PidFile::class)),
            Type\instance_of(SignallerInterface::class)->assert($container->get(SignallerInterface::class)),
        );
    }
}
