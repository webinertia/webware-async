<?php

declare(strict_types=1);

namespace Webware\Async\Launcher\Container;

use Psl\Env;
use Psl\Exception\InvariantViolationException;
use Psl\Type;
use Psl\Type\Exception\Exception as TypeException;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;
use Psr\Container\NotFoundExceptionInterface;
use Webware\Async\Bootstrap\WorkerBootstrap;
use Webware\Async\Config\ServerConfigFactory;
use Webware\Async\ConfigProvider;
use Webware\Async\Launcher\ServerLauncher;
use Webware\Async\PathResolver;
use Webware\Async\Process\RunState;
use Webware\Async\Server\ServerAdapterInterface;

final readonly class ServerLauncherFactory
{
    /**
     * @throws ContainerExceptionInterface
     * @throws Env\Exception\RuntimeException
     * @throws InvariantViolationException
     * @throws NotFoundExceptionInterface
     * @throws TypeException
     */
    public function __invoke(ContainerInterface $container): ServerLauncher
    {
        $config = Type\shape(
            [ConfigProvider::HTTP_SERVER => Type\dict(Type\string(), Type\mixed())],
            allowUnknownFields: true,
        )->assert($container->get('config'));

        return new ServerLauncher(
            adapter      : Type\instance_of(ServerAdapterInterface::class)
                ->assert($container->get(ServerAdapterInterface::class)),
            configFactory: new ServerConfigFactory(new PathResolver(Env\current_dir())),
            bootstrap    : Type\instance_of(WorkerBootstrap::class)->assert($container->get(WorkerBootstrap::class)),
            settings     : $config[ConfigProvider::HTTP_SERVER],
            runState     : Type\instance_of(RunState::class)->assert($container->get(RunState::class)),
        );
    }
}
