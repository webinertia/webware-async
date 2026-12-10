<?php

declare(strict_types=1);

namespace Webware\Async\Launcher;

use Override;
use Psl\Exception\InvariantViolationException;
use Psl\Type;
use Psl\Type\Exception\Exception as TypeException;
use TrueAsync\HttpServerConfig;
use TrueAsync\HttpServerException;
use Webware\Async\Bootstrap\WorkerBootstrap;
use Webware\Async\Bootstrap\WorkerBootstrapInterface;
use Webware\Async\Config\ListenerValidator;
use Webware\Async\Config\ServerConfigFactory;
use Webware\Async\ConfigProvider;
use Webware\Async\Exception\BootstrapException;
use Webware\Async\Exception\ConfigurationException;
use Webware\Async\Exception\ExtensionNotLoadedException;
use Webware\Async\Exception\ProcessControlException;
use Webware\Async\Http\RequestDispatcher;
use Webware\Async\Http\ResponseEmitter;
use Webware\Async\Process\PidRecord;
use Webware\Async\Process\RunState;
use Webware\Async\Server\ServerAdapterInterface;

use function array_key_exists;
use function array_replace;
use function fwrite;
use function is_file;
use function posix_getpid;
use function sprintf;

use const STDERR;

/**
 * The one start path shared by every entry.
 *
 * One worker: the application is built here, before the server starts, because the extension runs no bootloader then.
 * Several workers: this process builds nothing and every worker runs the bootloader, which builds its own application.
 *
 * @import-type Listener from ListenerValidator
 * @type Paths = array{autoload: string, container: string, pipeline: string, routes: ?string}
 * @mago-expect lint:cyclomatic-complexity
 */
final readonly class ServerLauncher implements LauncherInterface
{
    private const array DEFAULT_WATCH_PATHS = ['src', 'config'];

    /**
     * @param array<string, mixed> $settings the configuration under ConfigProvider::HTTP_SERVER
     */
    public function __construct(
        private ServerAdapterInterface $adapter,
        private ServerConfigFactory $configFactory,
        private WorkerBootstrapInterface $bootstrap,
        private array $settings,
        private RunState $runState,
    ) {}

    /**
     * @param array<string, mixed> $overrides
     * @throws BootstrapException
     * @throws ConfigurationException
     * @throws ExtensionNotLoadedException
     * @throws ProcessControlException
     * @throws HttpServerException
     * @throws InvariantViolationException
     * @throws TypeException
     */
    #[Override]
    public function launch(array $overrides = []): int
    {
        $settings = $this->withOverrides($overrides);
        $valid    = $this->configFactory->validate($settings);
        $config   = $this->configFactory->create($settings);

        $static     = $this->configFactory->staticHandlers($settings);
        $dispatcher = new RequestDispatcher(
            emitter: new ResponseEmitter($valid['stream_threshold']),
        );

        $this->runState->claim(
            new PidRecord(posix_getpid(), $config->getWorkers(), $this->listeners($valid['listeners'])),
        );

        $started = false;

        try {
            if ($config->getWorkers() > 1) {
                $this->configurePool($config, $this->configFactory->bootstrapPaths($valid['bootstrap']));
            }

            if (1 === $config->getWorkers()) {
                $this->bootstrap->boot();
            }

            if ($valid['hot_reload']['enabled'] && 1 === $config->getWorkers()) {
                $this->notice(
                    'Hot reload needs a worker pool, and the server runs one worker. Start it with --workers above 1.',
                );
            }

            $started = $this->adapter->start($config, $dispatcher->handle(...), $static);

            return $started ? 0 : 1;
        } finally {
            $this->runState->release();
        }
    }

    /**
     * @param Paths $paths
     * @throws HttpServerException
     */
    private function configurePool(HttpServerConfig $config, array $paths): void
    {
        /** @throws BootstrapException */
        $bootloader = static function () use ($paths): void {
            if (! is_file($paths['autoload'])) {
                throw new BootstrapException(sprintf('The autoloader "%s" does not exist.', $paths['autoload']));
            }

            require_once $paths['autoload'];

            new WorkerBootstrap($paths)->boot();
        };

        $config->setBootloader($bootloader);
        $config->enableReloadOnSignal();
    }

    /**
     * @param list<Listener> $listeners
     * @return list<string>
     */
    private function listeners(array $listeners): array
    {
        $names = [];
        foreach ($listeners as $listener) {
            $names[] = null === $listener['path']
                ? "{$listener['host']}:{$listener['port']}"
                : "unix:{$listener['path']}";
        }

        return $names;
    }

    /**
     * A startup notice about a setting that cannot take effect.
     */
    private function notice(string $message): void
    {
        fwrite(STDERR, "[webware-async] {$message}\n");
    }

    /**
     * Applies the command line options, which the config aggregator cannot do because it runs before the command.
     *
     * Each override replaces its setting for this run. The listener options change the first listener, and the hot
     * reload flag only switches the configured hot reload on.
     *
     * @param array<string, mixed> $overrides
     * @return array<string, mixed>
     * @throws InvariantViolationException
     * @throws TypeException
     */
    private function withOverrides(array $overrides): array
    {
        $settings = array_replace($this->settings, $overrides);

        if (array_key_exists(ConfigProvider::LISTENERS, $overrides)) {
            $listeners  = Type\vec(Type\mixed_dict());
            $requested  = $listeners->assert($overrides[ConfigProvider::LISTENERS]);
            $configured = $listeners->assert($this->settings[ConfigProvider::LISTENERS] ?? []);

            $configured[0] = ($requested[0] ?? []) + ($configured[0] ?? []);

            $settings[ConfigProvider::LISTENERS] = $configured;
        }

        if (! array_key_exists(ConfigProvider::HOT_RELOAD, $overrides)) {
            return $settings;
        }

        $reload = Type\mixed_dict()->assert($this->settings[ConfigProvider::HOT_RELOAD] ?? []);
        $paths  = Type\vec(Type\non_empty_string())->assert($reload['paths'] ?? []);

        $settings[ConfigProvider::HOT_RELOAD] =
            [
                'enabled' => true,
                'paths'   => [] === $paths ? self::DEFAULT_WATCH_PATHS : $paths,
            ] + $reload;

        return $settings;
    }
}
