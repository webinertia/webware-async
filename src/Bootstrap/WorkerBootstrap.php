<?php

declare(strict_types=1);

namespace Webware\Async\Bootstrap;

use Mezzio\Application;
use Mezzio\MiddlewareFactory;
use Override;
use Psl\Type;
use Psl\Type\Exception\Exception as TypeException;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;
use Psr\Container\NotFoundExceptionInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Webware\Async\Event\WorkerStartedEvent;
use Webware\Async\EventDispatch;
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
final readonly class WorkerBootstrap implements WorkerBootstrapInterface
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
            $app     = Type\instance_of(RequestHandlerInterface::class)->assert($container->get(Application::class));
            $factory = Type\instance_of(MiddlewareFactory::class)->assert($container->get(MiddlewareFactory::class));
        } catch (ContainerExceptionInterface|NotFoundExceptionInterface|TypeException $exception) {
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

        EventDispatch::fromContainer($container)->dispatch(new WorkerStartedEvent(WorkerState::id()));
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
        try {
            return Type\instance_of(ContainerInterface::class)->assert($this->load($this->paths['container']));
        } catch (TypeException $exception) {
            throw new BootstrapException(
                sprintf('"%s" must return a PSR-11 container.', $this->paths['container']),
                previous: $exception,
            );
        }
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
}
