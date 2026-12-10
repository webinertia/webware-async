<?php

declare(strict_types=1);

namespace Webware\Async\Bootstrap;

use Mezzio\Application;
use Mezzio\MiddlewareFactory;
use Override;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;
use Psr\Container\NotFoundExceptionInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Webware\Async\Exception\BootstrapException;
use Webware\Async\PathResolver;

use function is_callable;
use function is_file;
use function sprintf;

/**
 * Builds the application the way the Mezzio skeleton does: the container, the pipeline, then the routes file if it exists.
 *
 * Route providers are applied by the container, so a Webware application has no routes file.
 *
 * @type Paths = array{autoload: string, container: string, pipeline: string, routes: ?string}
 */
final readonly class SkeletonWorkerBootstrap implements WorkerBootstrapInterface
{
    private const string DEFAULT_AUTOLOAD  = 'vendor/autoload.php';
    private const string DEFAULT_CONTAINER = 'config/container.php';
    private const string DEFAULT_PIPELINE  = 'config/pipeline.php';
    private const string DEFAULT_ROUTES    = 'config/routes.php';

    /**
     * @param Paths $paths absolute paths
     */
    public function __construct(
        private array $paths,
    ) {}

    /**
     * @param array{autoload?: ?string, container?: ?string, pipeline?: ?string, routes?: ?string} $bootstrap
     * @return Paths
     */
    public static function paths(array $bootstrap, PathResolver $resolver): array
    {
        $routes = $resolver->absolute($bootstrap['routes'] ?? self::DEFAULT_ROUTES);

        return [
            'autoload'  => $resolver->absolute($bootstrap['autoload'] ?? self::DEFAULT_AUTOLOAD),
            'container' => $resolver->absolute($bootstrap['container'] ?? self::DEFAULT_CONTAINER),
            'pipeline'  => $resolver->absolute($bootstrap['pipeline'] ?? self::DEFAULT_PIPELINE),
            'routes'    => is_file($routes) ? $routes : null,
        ];
    }

    /**
     * @throws BootstrapException
     */
    #[Override]
    public function boot(): void
    {
        $container = $this->container();

        try {
            $app     = $this->application($container->get(Application::class));
            $factory = $this->middlewareFactory($container->get(MiddlewareFactory::class));
        } catch (ContainerExceptionInterface|NotFoundExceptionInterface $exception) {
            throw new BootstrapException(
                sprintf('Bootstrap failed: %s', $exception->getMessage()),
                previous: $exception,
            );
        }

        $this->apply($this->paths['pipeline'], $app, $factory, $container);

        $routes = $this->paths['routes'];
        if (null !== $routes) {
            $this->apply($routes, $app, $factory, $container);
        }

        WorkerState::set($app, $container);
    }

    /**
     * @throws BootstrapException
     */
    private function application(mixed $service): RequestHandlerInterface
    {
        if (! $service instanceof RequestHandlerInterface) {
            throw new BootstrapException(sprintf(
                'The container service "%s" is not a request handler.',
                Application::class,
            ));
        }

        return $service;
    }

    /**
     * @throws BootstrapException
     */
    private function apply(
        string $file,
        RequestHandlerInterface $app,
        MiddlewareFactory $factory,
        ContainerInterface $container,
    ): void {
        $callable = $this->load($file);
        if (! is_callable($callable)) {
            throw new BootstrapException(sprintf('"%s" must return a callable.', $file));
        }

        $callable($app, $factory, $container);
    }

    /**
     * @throws BootstrapException
     */
    private function container(): ContainerInterface
    {
        $container = $this->load($this->paths['container']);

        if (! $container instanceof ContainerInterface) {
            throw new BootstrapException(sprintf('"%s" must return a PSR-11 container.', $this->paths['container']));
        }

        return $container;
    }

    /**
     * @return (callable(RequestHandlerInterface, MiddlewareFactory, ContainerInterface): void)|ContainerInterface|scalar|null
     * @throws BootstrapException
     */
    private function load(string $file): mixed
    {
        if (! is_file($file)) {
            throw new BootstrapException(sprintf('Bootstrap file "%s" does not exist.', $file));
        }

        /** @var (callable(RequestHandlerInterface, MiddlewareFactory, ContainerInterface): void)|ContainerInterface|scalar|null */
        return require $file;
    }

    /**
     * @throws BootstrapException
     */
    private function middlewareFactory(mixed $service): MiddlewareFactory
    {
        if (! $service instanceof MiddlewareFactory) {
            throw new BootstrapException(sprintf(
                'The container service "%s" is not a middleware factory.',
                MiddlewareFactory::class,
            ));
        }

        return $service;
    }
}
