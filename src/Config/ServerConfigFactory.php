<?php

declare(strict_types=1);

namespace Webware\Async\Config;

use Psl\Exception\InvariantViolationException;
use Psl\Type\Exception\Exception as TypeException;
use TrueAsync\HttpServerConfig;
use TrueAsync\HttpServerException;
use TrueAsync\StaticHandler;
use Webware\Async\Bootstrap\WorkerBootstrap;
use Webware\Async\ConfigProvider;
use Webware\Async\Exception\ConfigurationException;
use Webware\Async\Exception\ExtensionNotLoadedException;
use Webware\Async\PathResolver;
use Webware\Async\Server\ExtensionGuard;

use function array_map;
use function Async\available_parallelism;
use function min;

/**
 * Builds the TrueAsync\HttpServerConfig from the validated configuration.
 *
 * The result is the extension's own object, so applying it needs the extension. Validation does not
 * (see ServerConfigValidator), and this class is covered by the integration suite.
 *
 * @import-type ValidConfig from ServerConfigValidator
 * @type Paths = array{autoload: string, container: string, pipeline: string, routes: ?string}
 */
final readonly class ServerConfigFactory
{
    public function __construct(
        private PathResolver $paths,
        private ServerConfigValidator $validator = new ServerConfigValidator(),
        private ListenerConfigurator $listeners = new ListenerConfigurator(),
        private CompressionConfigurator $compression = new CompressionConfigurator(),
        private LogConfigurator $log = new LogConfigurator(),
    ) {}

    /**
     * The bootstrap files, as absolute paths.
     *
     * @param array{autoload?: ?string, container?: ?string, pipeline?: ?string, routes?: ?string} $bootstrap
     * @return Paths
     */
    public function bootstrapPaths(array $bootstrap): array
    {
        return WorkerBootstrap::paths($bootstrap, $this->paths);
    }

    /**
     * @param array<string, mixed> $settings
     * @throws ConfigurationException
     * @throws ExtensionNotLoadedException
     * @throws HttpServerException
     * @throws InvariantViolationException
     * @throws TypeException
     */
    public function create(array $settings): HttpServerConfig
    {
        new ExtensionGuard()->assertLoaded();

        $valid  = $this->validator->validate($settings);
        $config = new HttpServerConfig();

        $this->listeners->configure($config, $valid['listeners']);
        $this->compression->configure($config, $valid['compression']);
        $this->log->configure($config, $valid['log']);

        $workers = $this->workers($valid);
        $config->setWorkers($workers);
        $config->setKeepAliveTimeout($valid['keep_alive_timeout']);
        $config->setShutdownTimeout($valid['shutdown_timeout']);
        $config->setMaxBodySize($valid['max_body_size']);
        $config->setBackpressureTargetMs($valid['backpressure_target_ms']);
        $config->setTrustedProxies($valid['trusted_proxies']);

        $this->optionalLimits($config, $valid);
        $this->tls($config, $valid['tls']);
        $this->hotReload($config, $valid['hot_reload'], $workers);

        return $config;
    }

    /**
     * The extension serves these itself, so they are added to the server and not to the config.
     *
     * @param array<string, mixed> $settings
     * @return list<StaticHandler>
     * @throws ConfigurationException
     * @throws HttpServerException
     * @throws InvariantViolationException
     */
    public function staticHandlers(array $settings): array
    {
        return new StaticMountConfigurator()->handlers($this->validator->validate($settings)['static'], $this->paths);
    }

    /**
     * Validates without needing the extension.
     *
     * @param array<string, mixed> $settings
     * @return ValidConfig
     * @throws ConfigurationException
     * @throws InvariantViolationException
     */
    public function validate(array $settings): array
    {
        return $this->validator->validate($settings);
    }

    /**
     * Hot reload is a pool feature in the extension, so it is applied only with more than one worker.
     *
     * @param array{enabled: bool, paths: list<string>, extensions: list<string>, debounce_ms: int, max_hold_ms: int} $reload
     * @throws HttpServerException
     */
    private function hotReload(HttpServerConfig $config, array $reload, int $workers): void
    {
        if (! $reload['enabled'] || $workers < 2) {
            return;
        }

        $config->enableHotReload(
            watchPaths: array_map($this->paths->absolute(...), $reload['paths']),
            extensions: $reload['extensions'],
            debounceMs: $reload['debounce_ms'],
            maxHoldMs : $reload['max_hold_ms'],
        );
    }

    /**
     * @param ValidConfig $valid
     * @throws HttpServerException
     */
    private function optionalLimits(HttpServerConfig $config, array $valid): void
    {
        if (null !== $valid['read_timeout']) {
            $config->setReadTimeout($valid['read_timeout']);
        }

        if (null !== $valid['write_timeout']) {
            $config->setWriteTimeout($valid['write_timeout']);
        }

        if (null !== $valid['max_connections']) {
            $config->setMaxConnections($valid['max_connections']);
        }

        if (null !== $valid['max_inflight_requests']) {
            $config->setMaxInflightRequests($valid['max_inflight_requests']);
        }
    }

    /**
     * @param ?array{certificate: string, private_key: string} $tls
     * @throws HttpServerException
     */
    private function tls(HttpServerConfig $config, ?array $tls): void
    {
        if (null === $tls) {
            return;
        }

        $config->enableTls(true);
        $config->setCertificate($tls['certificate']);
        $config->setPrivateKey($tls['private_key']);
    }

    /**
     * @param ValidConfig $valid
     */
    private function workers(array $valid): int
    {
        $workers = ConfigProvider::WORKERS_AUTO === $valid['workers'] ? available_parallelism() : $valid['workers'];
        $cap     = $valid['max_workers'];

        return null === $cap ? $workers : min($workers, $cap);
    }
}
