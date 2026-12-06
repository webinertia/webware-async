<?php

declare(strict_types=1);

namespace Webware\Async\Config;

use TrueAsync\HttpServerConfig;

final readonly class HttpServerConfigFactory
{
    public function __construct(
        private ListenerConfigurator $listener,
        private LimitsConfigurator $limits,
        private HotReloadConfigurator $hotReload,
    ) {}

    /**
     * @param array<array-key, mixed> $http
     */
    public function create(array $http): HttpServerConfig
    {
        $config = new HttpServerConfig();

        $this->listener->configure($config, $http);
        $this->limits->configure($config, $http);
        $this->hotReload->configure($config, $http);

        return $config;
    }
}
