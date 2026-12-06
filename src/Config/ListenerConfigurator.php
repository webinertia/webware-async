<?php

declare(strict_types=1);

namespace Webware\Async\Config;

use TrueAsync\HttpServerConfig;

final readonly class ListenerConfigurator
{
    public function __construct(
        private ValueNormalizer $values,
    ) {}

    /**
     * @param array<array-key, mixed> $http
     */
    public function configure(HttpServerConfig $config, array $http): void
    {
        $tls = $this->values->bool($http['tls'] ?? false, false);

        $config->addListener(
            $this->values->string($http['host'] ?? null, '0.0.0.0'),
            $this->values->int($http['port'] ?? null, 8080),
            $tls,
        );

        if ($tls) {
            $this->configureTls($config, $http);
        }
    }

    /**
     * @param array<array-key, mixed> $http
     */
    private function configureTls(HttpServerConfig $config, array $http): void
    {
        $certificate = $this->values->string($http['certificate'] ?? null, '');
        $privateKey  = $this->values->string($http['private_key'] ?? null, '');

        if ('' === $certificate || '' === $privateKey) {
            return;
        }

        $config->setCertificate($certificate);
        $config->setPrivateKey($privateKey);
    }
}
