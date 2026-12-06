<?php

declare(strict_types=1);

namespace Webware\Async;

use Webware\Async\Console\AsyncStartCommand;
use Webware\Async\Console\Container\AsyncStartCommandFactory;

/**
 * Default configuration for the TrueAsync server integration.
 */
final class ConfigProvider
{
    /**
     * @return array<string, mixed>
     */
    public function getDefaultConfig(): array
    {
        return [
            'http-server' => [
                'host'                   => '0.0.0.0',
                'port'                   => 8080,
                'workers'                => 'auto',
                'scheme'                 => 'http',
                'keep_alive_timeout'     => 30,
                'shutdown_timeout'       => 10,
                'max_body_size'          => 10_485_760,
                'backpressure_target_ms' => 20,
                'hot_reload'             => [
                    'enabled'     => false,
                    'paths'       => ['src', 'config'],
                    'extensions'  => ['php'],
                    'debounce_ms' => 300,
                    'max_hold_ms' => 2_000,
                ],
                'static'                 => [],
            ],
        ];
    }

    /**
     * @return array{factories: array<class-string, class-string>}
     */
    public function getDependencies(): array
    {
        return [
            'factories' => [
                AsyncStartCommand::class => AsyncStartCommandFactory::class,
            ],
        ];
    }

    /**
     * @return array{
     *     webware-async: array<string, mixed>,
     *     dependencies: array{factories: array<class-string, class-string>}
     * }
     */
    public function __invoke(): array
    {
        return [
            'webware-async' => $this->getDefaultConfig(),
            'dependencies'  => $this->getDependencies(),
        ];
    }
}
