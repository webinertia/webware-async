<?php

declare(strict_types=1);

namespace Webware\Async\Runtime;

use Async\AsyncCancellation;
use Async\Signal;
use Closure;
use Psr\Http\Server\RequestHandlerInterface;
use Throwable;
use TrueAsync\HttpServer;
use Webware\Async\Config\HotReloadConfigurator;
use Webware\Async\Config\HttpServerConfigFactory;
use Webware\Async\Config\LimitsConfigurator;
use Webware\Async\Config\ListenerConfigurator;
use Webware\Async\Config\ValueNormalizer;
use Webware\Async\Http\PsrRequestFactory;
use Webware\Async\Http\PsrResponseEmitter;
use Webware\Async\Http\RequestHandlerBridge;

use function array_filter;
use function array_values;
use function Async\await_any_or_fail;
use function Async\signal;
use function Async\spawn;
use function error_log;
use function getcwd;
use function is_array;
use function is_file;
use function sprintf;

/**
 * Initializes and starts the TrueAsync HTTP server.
 *
 * The extension owns every network concern: listeners, protocol parsing,
 * keep-alive, static files, worker threads, and graceful shutdown. This class
 * only turns configuration into extension objects, registers the PSR-7 bridge,
 * and calls HttpServer::start().
 */
final readonly class AsyncServerInitializer
{
    private HttpServerConfigFactory $configFactory;

    private RequestHandlerBridge $bridge;

    private StaticHandlerRegistrar $staticHandlers;

    private WorkerPolicy $workerPolicy;

    /**
     * @param array<array-key, mixed> $config
     * @param Closure(): RequestHandlerInterface $handler
     */
    public function __construct(
        private array $config,
        private Closure $handler,
    ) {
        $http   = $this->httpConfig();
        $cwd    = getcwd();
        $values = new ValueNormalizer();
        $scheme = $values->string($http['scheme'] ?? null, 'http');
        $debug  = $values->bool($http['debug'] ?? null, false);

        $paths               = new PathResolver(false === $cwd ? '.' : $cwd);
        $this->configFactory = new HttpServerConfigFactory(
            new ListenerConfigurator($values),
            new LimitsConfigurator($values),
            new HotReloadConfigurator($paths),
        );
        $this->bridge = new RequestHandlerBridge(
            new PsrRequestFactory($scheme),
            new PsrResponseEmitter(),
            $debug,
        );
        $this->staticHandlers = new StaticHandlerRegistrar($paths);
        $this->workerPolicy   = new WorkerPolicy();
    }

    public function start(): void
    {
        $http     = $this->httpConfig();
        $config   = $this->configFactory->create($http);
        $workers  = $this->workerPolicy->resolve($http['workers'] ?? 1);
        $handler  = $this->handler;
        $cwd      = getcwd();
        $autoload = (false === $cwd ? '.' : $cwd) . '/vendor/autoload.php';

        $bootstrap = static function () use ($handler, $autoload): void {
            if (is_file($autoload)) {
                require_once $autoload;
            }

            WorkerRuntime::set($handler());
        };

        $bootstrap = $bootstrap->bindTo(null, null) ?? $bootstrap;

        if ($workers > 1) {
            $config->setWorkers($workers);
            $config->setBootloader($bootstrap);
        }

        if ($workers <= 1) {
            $bootstrap();
        }

        $server = new HttpServer($config);

        $this->registerStaticHandlers($server);

        $server->addHttpHandler($this->bridge->handle(...));
        $this->installSignalHandler($server);

        $server->start();
    }

    /**
     * @param array<array-key, mixed> $default
     * @return array<array-key, mixed>
     */
    private function arrayValue(mixed $value, array $default): array
    {
        return is_array($value) ? $value : $default;
    }

    /**
     * @return array<array-key, mixed>
     */
    private function httpConfig(): array
    {
        return $this->arrayValue(
            $this->config['http-server'] ?? null,
            $this->config,
        );
    }

    private function installSignalHandler(HttpServer $server): void
    {
        spawn(static function () use ($server): void {
            try {
                await_any_or_fail([
                    signal(Signal::SIGTERM),
                    signal(Signal::SIGINT),
                    signal(Signal::SIGQUIT),
                ]);

                $server->stop();
            } catch (AsyncCancellation) {
                // The scheduler cancels the signal waiter during a normal shutdown.
                return;
            } catch (Throwable $exception) {
                error_log(sprintf(
                    'webware-async shutdown handler failed: %s: %s',
                    $exception::class,
                    $exception->getMessage(),
                ));
            }
        });
    }

    private function registerStaticHandlers(HttpServer $server): void
    {
        $this->staticHandlers->register($server, $this->staticMounts());
    }

    /**
     * @return list<array<array-key, mixed>>
     */
    private function staticMounts(): array
    {
        $mounts = $this->arrayValue($this->httpConfig()['static'] ?? null, []);

        return array_values(array_filter($mounts, is_array(...)));
    }
}
