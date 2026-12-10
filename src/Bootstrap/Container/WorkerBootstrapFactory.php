<?php

declare(strict_types=1);

namespace Webware\Async\Bootstrap\Container;

use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;
use Psr\Container\NotFoundExceptionInterface;
use Webware\Async\Bootstrap\WorkerBootstrap;
use Webware\Async\ConfigProvider;
use Webware\Async\PathResolver;

use function getcwd;

final readonly class WorkerBootstrapFactory
{
    /**
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function __invoke(ContainerInterface $container): WorkerBootstrap
    {
        /** @var array<string, array<string, mixed>> $config */
        $config = $container->get('config');

        /** @var array{autoload?: ?string, container?: ?string, pipeline?: ?string, routes?: ?string} $bootstrap */
        $bootstrap = $config[ConfigProvider::HTTP_SERVER][ConfigProvider::BOOTSTRAP] ?? [];

        return new WorkerBootstrap(WorkerBootstrap::paths(
            $bootstrap,
            new PathResolver((string) getcwd()),
        ));
    }
}
