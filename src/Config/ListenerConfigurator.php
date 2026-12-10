<?php

declare(strict_types=1);

namespace Webware\Async\Config;

use TrueAsync\HttpServerConfig;
use TrueAsync\HttpServerException;

/**
 * @import-type Listener from ListenerValidator
 *
 * @internal
 */
final readonly class ListenerConfigurator
{
    /**
     * @param list<Listener> $listeners
     * @throws HttpServerException
     */
    public function configure(HttpServerConfig $config, array $listeners): void
    {
        foreach ($listeners as $listener) {
            $this->add($config, $listener);
        }
    }

    /**
     * @param Listener $listener
     * @throws HttpServerException
     */
    private function add(HttpServerConfig $config, array $listener): void
    {
        $path = $listener['path'];
        if (null !== $path) {
            $config->addUnixListener($path);

            return;
        }

        /** @var string $host */
        $host = $listener['host'];
        /** @var int $port */
        $port = $listener['port'];

        match ($listener['protocol']) {
            'http2' => $config->addHttp2Listener(
                host: $host,
                port: $port,
                tls : $listener['tls'],
            ),
            'http3' => $config->addHttp3Listener(
                host: $host,
                port: $port,
            ),
            default => $config->addHttp1Listener(
                host: $host,
                port: $port,
                tls : $listener['tls'],
            ),
        };
    }
}
