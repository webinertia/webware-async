<?php

declare(strict_types=1);

namespace WebwareTestIntegration\Async\Fixtures\Mezzio;

use Laminas\ConfigAggregator\ArrayProvider;
use Laminas\ConfigAggregator\ConfigAggregator;
use Laminas\Diactoros\ConfigProvider as DiactorosConfigProvider;
use Laminas\HttpHandlerRunner\ConfigProvider as HandlerRunnerConfigProvider;
use Laminas\ServiceManager\AbstractFactory\ReflectionBasedAbstractFactory;
use Laminas\ServiceManager\ServiceManager;
use Mezzio\ConfigProvider as MezzioConfigProvider;
use Mezzio\Router\ConfigProvider as RouterConfigProvider;
use Mezzio\Router\FastRouteRouter\ConfigProvider as FastRouteConfigProvider;
use Webware\Async\ConfigProvider as AsyncConfigProvider;

use function dirname;
use function getenv;

/**
 * Builds a Mezzio container the way the skeleton does: a config aggregator, then a service manager.
 */
final readonly class ContainerBuilder
{
    /**
     * @param array<string, mixed> $fixture settings of the fixture application
     */
    public static function build(array $fixture): ServiceManager
    {
        $config = new ConfigAggregator([
            DiactorosConfigProvider::class,
            HandlerRunnerConfigProvider::class,
            MezzioConfigProvider::class,
            RouterConfigProvider::class,
            FastRouteConfigProvider::class,
            AsyncConfigProvider::class,
            new ArrayProvider([
                'dependencies' => [
                    'invokables' => [WorkerIdentity::class => WorkerIdentity::class],
                    'factories'  => [
                        PingHandler::class     => ReflectionBasedAbstractFactory::class,
                        FormHandler::class     => ReflectionBasedAbstractFactory::class,
                        RedirectHandler::class => ReflectionBasedAbstractFactory::class,
                    ],
                ],
                AsyncConfigProvider::HTTP_SERVER =>
                    [
                        AsyncConfigProvider::BOOTSTRAP     => [
                            'autoload' =>
                                dirname(
                                    path  : __DIR__,
                                    levels: 4,
                                ) . '/vendor/autoload.php',
                        ],
                        AsyncConfigProvider::LOG           => ['severity' => 'off'],
                        AsyncConfigProvider::STATIC_MOUNTS => [[
                            'prefix' => '/assets/',
                            'root'   => dirname(__DIR__) . '/assets',
                        ]],
                    ]
                        + (
                            false === getenv('ASYNC_PID_FILE')
                                ? []
                                : [AsyncConfigProvider::PID_FILE => getenv('ASYNC_PID_FILE')]
                        ),
            ]),
            new ArrayProvider($fixture),
        ])->getMergedConfig();

        $container = new ServiceManager($config['dependencies']);
        $container->setService('config', $config);

        return $container;
    }
}
