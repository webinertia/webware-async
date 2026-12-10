<?php

declare(strict_types=1);

namespace Webware\Async\Launcher\Container;

use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;
use Psr\Container\NotFoundExceptionInterface;
use Webware\Async\Bootstrap\SkeletonWorkerBootstrap;
use Webware\Async\Config\ServerConfigFactory;
use Webware\Async\ConfigProvider;
use Webware\Async\Launcher\ServerLauncher;
use Webware\Async\PathResolver;
use Webware\Async\Server\ServerAdapterInterface;

use function getcwd;

final readonly class ServerLauncherFactory
{
    /**
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function __invoke(ContainerInterface $container): ServerLauncher
    {
        /** @var array<string, array<string, mixed>> $config */
        $config = $container->get('config');

        return new ServerLauncher(
            adapter      : $container->get(ServerAdapterInterface::class),
            configFactory: new ServerConfigFactory(),
            bootstrap    : $container->get(SkeletonWorkerBootstrap::class),
            paths        : new PathResolver((string) getcwd()),
            settings     : $config[ConfigProvider::HTTP_SERVER] ?? [],
        );
    }
}
