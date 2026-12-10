<?php

declare(strict_types=1);

namespace Webware\Async\Bootstrap\Container;

use Psl\Env;
use Psl\Exception\InvariantViolationException;
use Psl\Type;
use Psl\Type\Exception\Exception as TypeException;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;
use Psr\Container\NotFoundExceptionInterface;
use Webware\Async\Bootstrap\WorkerBootstrap;
use Webware\Async\Config\ServerConfigSchema;
use Webware\Async\ConfigProvider;
use Webware\Async\PathResolver;

final readonly class WorkerBootstrapFactory
{
    /**
     * @throws ContainerExceptionInterface
     * @throws Env\Exception\RuntimeException
     * @throws InvariantViolationException
     * @throws NotFoundExceptionInterface
     * @throws TypeException
     */
    public function __invoke(ContainerInterface $container): WorkerBootstrap
    {
        /** @var array{http-server: array{bootstrap: array{autoload: ?string, container: ?string, pipeline: ?string, routes: ?string}}} $config */
        $config = Type\shape(
            [
                ConfigProvider::HTTP_SERVER => Type\shape(
                    [ConfigProvider::BOOTSTRAP => ServerConfigSchema::bootstrap()],
                    allowUnknownFields: true,
                ),
            ],
            allowUnknownFields: true,
        )->assert($container->get('config'));

        return new WorkerBootstrap(WorkerBootstrap::paths(
            $config[ConfigProvider::HTTP_SERVER][ConfigProvider::BOOTSTRAP],
            new PathResolver(Env\current_dir()),
        ));
    }
}
