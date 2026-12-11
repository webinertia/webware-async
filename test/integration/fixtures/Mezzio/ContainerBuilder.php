<?php

declare(strict_types=1);

namespace WebwareTestIntegration\Async\Fixtures\Mezzio;

use Laminas\ConfigAggregator\ArrayProvider;
use Laminas\ConfigAggregator\ConfigAggregator;
use Laminas\Diactoros\ConfigProvider as DiactorosConfigProvider;
use Laminas\HttpHandlerRunner\ConfigProvider as HandlerRunnerConfigProvider;
use Laminas\ServiceManager\AbstractFactory\ReflectionBasedAbstractFactory;
use Laminas\ServiceManager\ServiceManager;
use Laminas\Stratigility\Middleware\ErrorHandler;
use Mezzio\ConfigProvider as MezzioConfigProvider;
use Mezzio\Router\ConfigProvider as RouterConfigProvider;
use Mezzio\Router\FastRouteRouter\ConfigProvider as FastRouteConfigProvider;
use Phly\EventDispatcher\EventDispatcher;
use Webware\Async\ConfigProvider as AsyncConfigProvider;
use Webware\Async\Event\ResponseSentEvent;
use Webware\Async\Event\ServerStartEvent;
use Webware\Async\Event\WorkerStartedEvent;
use Webware\Event\ConfigProvider as EventConfigProvider;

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
            EventConfigProvider::class,
            new ArrayProvider([
                'dependencies' => [
                    'delegators' => [
                        ErrorHandler::class => [ErrorHandlerListenerDelegator::class],
                    ],
                    'invokables' => [WorkerIdentity::class => WorkerIdentity::class],
                    'factories' =>
                        [
                            PingHandler::class               => ReflectionBasedAbstractFactory::class,
                            RecordingErrorListener::class    => ReflectionBasedAbstractFactory::class,
                            SlowHandler::class               => ReflectionBasedAbstractFactory::class,
                            ThrowingHandler::class           => ReflectionBasedAbstractFactory::class,
                            FatalHandler::class              => ReflectionBasedAbstractFactory::class,
                            StatusHandler::class             => ReflectionBasedAbstractFactory::class,
                            BrokenStreamHandler::class       => ReflectionBasedAbstractFactory::class,
                            EchoTokenHandler::class          => ReflectionBasedAbstractFactory::class,
                            RequestDescriptionHandler::class => ReflectionBasedAbstractFactory::class,
                            MultiCookieHandler::class        => ReflectionBasedAbstractFactory::class,
                            FirstStampMiddleware::class      => ReflectionBasedAbstractFactory::class,
                            SecondStampMiddleware::class     => ReflectionBasedAbstractFactory::class,
                            GuardMiddleware::class           => ReflectionBasedAbstractFactory::class,
                            StampHandler::class              => ReflectionBasedAbstractFactory::class,
                            RecordingListener::class         => ReflectionBasedAbstractFactory::class,
                            EventDispatcher::class           => ReflectionBasedAbstractFactory::class,
                            FormHandler::class               => ReflectionBasedAbstractFactory::class,
                            RedirectHandler::class           => ReflectionBasedAbstractFactory::class,
                        ]
                            + (
                                false === getenv('ASYNC_WITHOUT_DISCONNECT_HANDLER')
                                    ? []
                                    : [ErrorHandler::class => PlainErrorHandlerFactory::class]
                            ),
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
                        AsyncConfigProvider::LOG           => false === getenv('ASYNC_ACCESS_LOG')
                            ? ['severity' => 'off']
                            : [
                                'severity' => 'info',
                                'sinks'    => [[
                                    'type'     => 'file',
                                    'path'     => getenv('ASYNC_ACCESS_LOG'),
                                    'format'   => 'json',
                                    'category' => 'access',
                                    'level'    => 'info',
                                ]],
                            ],
                        AsyncConfigProvider::STATIC_MOUNTS => [[
                            'prefix' => '/assets/',
                            'root'   => dirname(__DIR__) . '/assets',
                        ]],
                        AsyncConfigProvider::HOT_RELOAD    => ['paths' => ['config']],
                    ]
                        + (
                            false === getenv('ASYNC_PID_FILE')
                                ? []
                                : [AsyncConfigProvider::PID_FILE => getenv('ASYNC_PID_FILE')]
                        ),
                'listeners'    => false === getenv('ASYNC_EVENT_LOG')
                    ? []
                    : [
                        ResponseSentEvent::class  => [RecordingListener::class],
                        WorkerStartedEvent::class => [RecordingListener::class],
                        ServerStartEvent::class   => [RecordingListener::class],
                    ],
            ]),
            new ArrayProvider($fixture),
        ])->getMergedConfig();

        $container = new ServiceManager($config['dependencies']);
        $container->setService('config', $config);

        return $container;
    }
}
