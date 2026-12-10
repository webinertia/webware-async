<?php

declare(strict_types=1);

namespace Webware\Async\Config;

use Psl\Exception\InvariantViolationException;
use Psl\Type\Exception\Exception as TypeException;
use Webware\Async\ConfigProvider;
use Webware\Async\Exception\ConfigurationException;

use function array_unique;
use function count;
use function sprintf;

/**
 * Validates the configuration under ConfigProvider::HTTP_SERVER and fills in defaults.
 *
 * Pure PHP: nothing here needs the TrueAsync extension, so every rule is unit tested.
 * Filesystem checks (readable certificate, existing watch paths) need the application root
 * and belong to the code that starts the server.
 *
 * @import-type Listener from ListenerValidator
 * @import-type RawListener from ListenerValidator
 * @import-type Log from LogValidator
 * @type Compression = array{enabled: bool, level?: int, brotli?: int, zstd?: int, min_size?: int, mime_types?: list<string>}
 * @type HotReload = array{enabled: bool, paths: list<string>, extensions: list<string>, debounce_ms: int, max_hold_ms: int}
 * @import-type StaticMount from StaticMountValidator
 * @type Tls = array{certificate: string, private_key: string}
 * @type ValidConfig = array{
 *     listeners: list<Listener>,
 *     workers: 'auto'|positive-int,
 *     max_workers: ?positive-int,
 *     keep_alive_timeout: int,
 *     read_timeout: ?int,
 *     write_timeout: ?int,
 *     shutdown_timeout: int,
 *     max_body_size: positive-int,
 *     max_connections: ?positive-int,
 *     max_inflight_requests: ?positive-int,
 *     backpressure_target_ms: int,
 *     compression: Compression,
 *     trusted_proxies: list<string>,
 *     tls: ?Tls,
 *     static: list<StaticMount>,
 *     hot_reload: HotReload,
 *     stream_threshold: positive-int,
 *     bootstrap: array{autoload: ?string, container: ?string, pipeline: ?string, routes: ?string},
 *     pid_file: string,
 *     reset: array<string, string>,
 *     log: Log,
 * }
 */
final readonly class ServerConfigValidator
{
    private const array DEFAULT_EXTENSIONS = ['php'];

    private const array DEFAULT_SINKS = [['type' => 'stderr', 'format' => 'pretty']];

    public function __construct(
        private ListenerValidator $listeners = new ListenerValidator(),
        private LogValidator $log = new LogValidator(),
        private StaticMountValidator $mounts = new StaticMountValidator(),
    ) {}

    /**
     * @param array<string, mixed> $config the array under ConfigProvider::HTTP_SERVER as aggregated, so the provider defaults are already in it
     * @return ValidConfig the list defaults applied
     * @throws ConfigurationException
     * @throws InvariantViolationException
     */
    public function validate(array $config): array
    {
        try {
            /** @var array{listeners: list<RawListener>, tls: ?Tls, hot_reload: HotReload, log: Log, static: list<StaticMount>} $valid */
            $valid = ServerConfigSchema::create()->assert($config);
        } catch (TypeException $exception) {
            throw new ConfigurationException(
                sprintf('Invalid "%s" configuration: %s', ConfigProvider::HTTP_SERVER, $exception->getMessage()),
                previous: $exception,
            );
        }

        $this->hotReload($valid['hot_reload']);
        $this->log->validate($valid['log']);
        $this->mounts->validate($valid['static']);

        $listeners = $this->listeners->validate($valid['listeners']);
        foreach ($listeners as $index => $listener) {
            if ($listener['tls'] && null === $valid['tls']) {
                throw new ConfigurationException(sprintf(
                    'Listener %d needs TLS but "tls" has no certificate and private key.',
                    $index,
                ));
            }
        }

        $reload = $valid['hot_reload'];
        $log    = $valid['log'];

        /** @var ValidConfig */
        return [
            'listeners' => $listeners,
            'hot_reload' =>
                ['extensions' => [] === $reload['extensions'] ? self::DEFAULT_EXTENSIONS : $reload['extensions']]
                    + $reload,
            'log'       => ['sinks' => [] === $log['sinks'] ? self::DEFAULT_SINKS : $log['sinks']] + $log,
        ] + $valid;
    }

    /**
     * @param HotReload $reload
     * @throws ConfigurationException
     */
    private function hotReload(array $reload): void
    {
        if ($reload['enabled'] && [] === $reload['paths']) {
            throw new ConfigurationException('Hot reload is enabled but "paths" is empty.');
        }

        if (count(array_unique($reload['extensions'])) !== count($reload['extensions'])) {
            throw new ConfigurationException('Hot reload "extensions" contains duplicates.');
        }
    }
}
