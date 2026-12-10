<?php

declare(strict_types=1);

namespace WebwareTest\Async\Bootstrap;

use Mezzio\Application;
use Mezzio\MiddlewareFactory;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Webware\Async\Bootstrap\WorkerBootstrap;
use Webware\Async\Bootstrap\WorkerState;
use Webware\Async\Exception\BootstrapException;
use Webware\Async\PathResolver;

use function file_put_contents;
use function glob;
use function mkdir;
use function rmdir;
use function sys_get_temp_dir;
use function uniqid;
use function unlink;

#[CoversClass(WorkerBootstrap::class)]
final class WorkerBootstrapTest extends TestCase
{
    private const string HANDLER = 'new class implements \Psr\Http\Server\RequestHandlerInterface { public array $steps = []; public function handle(\Psr\Http\Message\ServerRequestInterface $r): \Psr\Http\Message\ResponseInterface { return new \Laminas\Diactoros\Response\TextResponse("x"); } }';

    private string $root;

    #[Test]
    public function buildsTheApplicationThroughTheContainerPipelineAndRoutes(): void
    {
        $this->writeContainer(self::HANDLER);
        $this->write('pipeline', '<?php return static function ($app) { $app->steps[] = "pipeline"; };');
        $this->write('routes', '<?php return static function ($app) { $app->steps[] = "routes"; };');

        $this->bootstrap()->boot();

        static::assertSame(['pipeline', 'routes'], WorkerState::handler()->steps);
        static::assertNotNull(WorkerState::container());
    }

    #[Test]
    public function failsWhenTheApplicationIsNotARequestHandler(): void
    {
        $this->writeContainer("'not a handler'");

        $this->expectException(BootstrapException::class);
        $this->expectExceptionMessage('Expected "Psr\Http\Server\RequestHandlerInterface"');

        $this->bootstrap()->boot();
    }

    #[Test]
    public function failsWhenTheContainerFileDoesNotReturnAContainer(): void
    {
        $this->write('container', '<?php return 5;');

        $this->expectException(BootstrapException::class);
        $this->expectExceptionMessage('must return a PSR-11 container');

        $this->bootstrap()->boot();
    }

    #[Test]
    public function failsWhenTheContainerFileIsMissing(): void
    {
        $this->expectException(BootstrapException::class);
        $this->expectExceptionMessage('does not exist');

        $this->bootstrap()->boot();
    }

    #[Test]
    public function failsWhenTheMiddlewareFactoryIsNotAMiddlewareFactory(): void
    {
        $this->writeContainer(self::HANDLER, factory: "'not a factory'");

        $this->expectException(BootstrapException::class);
        $this->expectExceptionMessage('Expected "Mezzio\MiddlewareFactory"');

        $this->bootstrap()->boot();
    }

    #[Test]
    public function failsWhenThePipelineFileDoesNotReturnACallable(): void
    {
        $this->writeContainer(self::HANDLER);
        $this->write('pipeline', '<?php return 5;');

        $this->expectException(BootstrapException::class);
        $this->expectExceptionMessage('must return a callable');

        $this->bootstrap()->boot();
    }

    #[Test]
    public function keepsTheRoutesFileWhenItExists(): void
    {
        $this->write('routes', '<?php return static function () {};');

        $paths = WorkerBootstrap::paths(['pipeline' => 'other/pipeline.php'], new PathResolver($this->root));

        static::assertSame("{$this->root}/config/routes.php", $paths['routes']);
        static::assertSame("{$this->root}/other/pipeline.php", $paths['pipeline']);
    }

    #[Test]
    public function resolvesTheSkeletonDefaultsAndOmitsAMissingRoutesFile(): void
    {
        $paths = WorkerBootstrap::paths([], new PathResolver($this->root));

        static::assertSame(
            [
                'autoload'  => "{$this->root}/vendor/autoload.php",
                'container' => "{$this->root}/config/container.php",
                'pipeline'  => "{$this->root}/config/pipeline.php",
                'routes'    => null,
            ],
            $paths,
        );
    }

    #[Test]
    public function skipsTheRoutesFileWhenThereIsNone(): void
    {
        $this->writeContainer(self::HANDLER);
        $this->write('pipeline', '<?php return static function ($app) { $app->steps[] = "pipeline"; };');

        $this->bootstrap()->boot();

        static::assertSame(['pipeline'], WorkerState::handler()->steps);
    }

    #[Test]
    public function wrapsContainerExceptions(): void
    {
        $this->writeContainer(self::HANDLER, exception: 'container');

        $this->expectException(BootstrapException::class);
        $this->expectExceptionMessage('Bootstrap failed: wiring error');

        $this->bootstrap()->boot();
    }

    #[Test]
    public function wrapsContainerFailures(): void
    {
        $this->writeContainer(self::HANDLER, exception: 'not_found');

        $this->expectException(BootstrapException::class);
        $this->expectExceptionMessage('Bootstrap failed: no such service');

        $this->bootstrap()->boot();
    }

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir() . '/webware-async-' . uniqid();
        mkdir("{$this->root}/config", permissions: 0o777, recursive: true);
    }

    protected function tearDown(): void
    {
        WorkerState::clear();

        $files = glob("{$this->root}/config/*.php");
        foreach (false === $files ? [] : $files as $file) {
            unlink($file);
        }

        rmdir("{$this->root}/config");
        rmdir($this->root);
    }

    private function bootstrap(): WorkerBootstrap
    {
        return new WorkerBootstrap(WorkerBootstrap::paths([], new PathResolver($this->root)));
    }

    private function write(string $name, string $contents): void
    {
        static::assertNotFalse(file_put_contents("{$this->root}/config/{$name}.php", $contents));
    }

    private function writeContainer(string $application, string $exception = 'none', ?string $factory = null): void
    {
        $app           = Application::class;
        $factoryId     = MiddlewareFactory::class;
        $factoryObject = $factory ?? 'new \Mezzio\MiddlewareFactory(new \Mezzio\MiddlewareContainer($this))';

        $throw = match ($exception) {
            'not_found'
                => 'throw new class(\'no such service\') extends \RuntimeException implements \Psr\Container\NotFoundExceptionInterface {};',
            'container'
                => 'throw new class(\'wiring error\') extends \RuntimeException implements \Psr\Container\ContainerExceptionInterface {};',
            default => '',
        };

        $this->write('container', <<<PHP
            <?php
            return new class({$application}) implements \Psr\Container\ContainerInterface {
                public function __construct(private mixed \$app) {}
                public function get(string \$id): mixed {
                    {$throw}
                    return match (\$id) {
                        '{$app}' => \$this->app,
                        '{$factoryId}' => {$factoryObject},
                        default => null,
                    };
                }
                public function has(string \$id): bool { return true; }
            };
            PHP);
    }
}
