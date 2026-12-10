<?php

declare(strict_types=1);

namespace Webware\Async\Launcher;

use Override;
use Psl\Exception\InvariantViolationException;
use TrueAsync\HttpServerConfig;
use TrueAsync\HttpServerException;
use Webware\Async\Bootstrap\SkeletonWorkerBootstrap;
use Webware\Async\Bootstrap\WorkerBootstrapInterface;
use Webware\Async\Config\ServerConfigFactory;
use Webware\Async\ConfigProvider;
use Webware\Async\Exception\BootstrapException;
use Webware\Async\Exception\ConfigurationException;
use Webware\Async\Exception\ExtensionNotLoadedException;
use Webware\Async\Http\RequestDispatcher;
use Webware\Async\Http\ResponseEmitter;
use Webware\Async\PathResolver;
use Webware\Async\Server\ServerAdapterInterface;

use function array_key_exists;
use function array_replace_recursive;
use function is_file;
use function sprintf;

/**
 * The one start path shared by every entry.
 *
 * One worker: the application is built here, before the server starts, because the extension runs no bootloader then.
 * Several workers: this process builds nothing and every worker runs the bootloader, which builds its own application.
 *
 * @type Paths = array{autoload: string, container: string, pipeline: string, routes: ?string}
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
        private PathResolver $paths,
        private array $settings,
    ) {}

    /**
     * @param array<string, mixed> $overrides
     * @throws BootstrapException
     * @throws ConfigurationException
     * @throws ExtensionNotLoadedException
     * @throws HttpServerException
     * @throws InvariantViolationException
     */
    #[Override]
    public function launch(array $overrides = []): int
    {
        $settings = $this->merge($overrides);
        $valid    = $this->configFactory->validate($settings);
        $config   = $this->configFactory->create($settings, $this->paths);

        $dispatcher = new RequestDispatcher(
            emitter: new ResponseEmitter($valid['stream_threshold']),
        );

        if ($config->getWorkers() > 1) {
            $this->configurePool($config, SkeletonWorkerBootstrap::paths($valid['bootstrap'], $this->paths));

            return $this->start($config, $dispatcher);
        }

        $this->bootstrap->boot();

        return $this->start($config, $dispatcher);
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

            new SkeletonWorkerBootstrap($paths)->boot();
        };

        $config->setBootloader($bootloader);
        $config->enableReloadOnSignal();
    }

    /**
     * @param array<string, mixed> $overrides
     * @return array<string, mixed>
     */
    private function merge(array $overrides): array
    {
        $settings = array_replace_recursive($this->settings, $overrides);

        if (! array_key_exists(ConfigProvider::HOT_RELOAD, $overrides)) {
            return $settings;
        }

        /** @var array{paths?: list<string>} $reload */
        $reload = $settings[ConfigProvider::HOT_RELOAD] ?? [];

        if ([] === ($reload['paths'] ?? [])) {
            $settings[ConfigProvider::HOT_RELOAD] = ['paths' => self::DEFAULT_WATCH_PATHS] + $reload;
        }

        return $settings;
    }

    private function start(HttpServerConfig $config, RequestDispatcher $dispatcher): int
    {
        return $this->adapter->start($config, $dispatcher->handle(...)) ? 0 : 1;
    }
}
