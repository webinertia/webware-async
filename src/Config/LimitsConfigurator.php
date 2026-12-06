<?php

declare(strict_types=1);

namespace Webware\Async\Config;

use TrueAsync\HttpServerConfig;

use function array_key_exists;
use function is_bool;

final readonly class LimitsConfigurator
{
    public function __construct(
        private ValueNormalizer $values,
    ) {}

    /**
     * @param array<array-key, mixed> $http
     */
    public function configure(HttpServerConfig $config, array $http): void
    {
        $config->setKeepAliveTimeout($this->values->int($http['keep_alive_timeout'] ?? null, 30));
        $config->setShutdownTimeout($this->values->int($http['shutdown_timeout'] ?? null, 10));
        $config->setMaxBodySize($this->values->int($http['max_body_size'] ?? null, 10_485_760));
        $config->setBackpressureTargetMs($this->values->int($http['backpressure_target_ms'] ?? null, 20));

        if (array_key_exists('read_timeout', $http)) {
            $config->setReadTimeout($this->values->int($http['read_timeout'], 0));
        }

        if (array_key_exists('write_timeout', $http)) {
            $config->setWriteTimeout($this->values->int($http['write_timeout'], 0));
        }

        if (array_key_exists('compression', $http) && is_bool($http['compression'])) {
            $config->setCompressionEnabled($http['compression']);
        }
    }
}
