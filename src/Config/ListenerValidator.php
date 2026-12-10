<?php

declare(strict_types=1);

namespace Webware\Async\Config;

use Webware\Async\Exception\ConfigurationException;

use function array_key_exists;
use function sprintf;

/**
 * @type Listener = array{host: ?string, port: ?int, path: ?string, protocol: 'http1'|'http2'|'http3'|'unix', tls: bool}
 * @type RawListener = array{host?: string, port?: int, path?: string, protocol?: 'http1'|'http2'|'http3'|'unix', tls?: bool}
 *
 * @internal
 */
final readonly class ListenerValidator
{
    /**
     * @param list<RawListener> $entries
     * @return list<Listener>
     * @throws ConfigurationException
     */
    public function validate(array $entries): array
    {
        $listeners = [];
        $seen      = [];

        foreach ([] === $entries ? [[]] : $entries as $index => $entry) {
            $listener = $this->normalise($index, $entry);

            $key = $this->key($listener);
            if (array_key_exists($key, $seen)) {
                throw new ConfigurationException(sprintf('Listener %d: "%s" is already listened on.', $index, $key));
            }

            $seen[$key]  = true;
            $listeners[] = $listener;
        }

        return $listeners;
    }

    /**
     * @param Listener $listener
     */
    private function key(array $listener): string
    {
        return null === $listener['path'] ? "{$listener['host']}:{$listener['port']}" : "unix:{$listener['path']}";
    }

    /**
     * @param RawListener $entry
     * @return Listener
     * @throws ConfigurationException
     */
    private function normalise(int $index, array $entry): array
    {
        $protocol = $entry['protocol'] ?? 'http1';

        if ('unix' === $protocol) {
            $path = $entry['path'] ?? null;
            if (null === $path) {
                throw new ConfigurationException(sprintf('Listener %d: a unix listener needs a path.', $index));
            }

            return ['host' => null, 'port' => null, 'path' => $path, 'protocol' => $protocol, 'tls' => false];
        }

        return [
            'host'     => $entry['host'] ?? '0.0.0.0',
            'port'     => $entry['port'] ?? 8080,
            'path'     => null,
            'protocol' => $protocol,
            'tls'      => 'http3' === $protocol || ($entry['tls'] ?? false),
        ];
    }
}
