<?php

declare(strict_types=1);

namespace WebwareTest\Async\Bootstrap;

use Mezzio\Application;
use Mezzio\MiddlewareFactory;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Webware\Async\Bootstrap\SkeletonWorkerBootstrap;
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

#[CoversClass(SkeletonWorkerBootstrap::class)]
final class SkeletonWorkerBootstrapTest extends TestCase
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
        $this->writeContainer('new stdClass()');

        $this->expectException(BootstrapException::class);
        $this->expectExceptionMessage('is not a request handler');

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
        $this->writeContainer(self::HANDLER, factory: 'new \stdClass()');

        $this->expectException(BootstrapException::class);
        $this->expectExceptionMessage('is not a middleware factory');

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

        $paths = SkeletonWorkerBootstrap::paths(['pipeline' => 'other/pipeline.php'], new PathResolver($this->root));

        static::assertSame("{$this->root}/config/routes.php", $paths['routes']);
        static::assertSame("{$this->root}/other/pipeline.php", $paths['pipeline']);
    }

    #[Test]
    public function resolvesTheSkeletonDefaultsAndOmitsAMissingRoutesFile(): void
    {
        $paths = SkeletonWorkerBootstrap::paths([], new PathResolver($this->root));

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
    public function wrapsContainerFailures(): void
    {
        $this->writeContainer(self::HANDLER, throws: 'true');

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

    private function bootstrap(): SkeletonWorkerBootstrap
    {
        return new SkeletonWorkerBootstrap(SkeletonWorkerBootstrap::paths([], new PathResolver($this->root)));
    }

    private function write(string $name, string $contents): void
    {
        static::assertNotFalse(file_put_contents("{$this->root}/config/{$name}.php", $contents));
    }

    private function writeContainer(string $application, string $throws = 'false', ?string $factory = null): void
    {
        $app           = Application::class;
        $factoryId     = MiddlewareFactory::class;
        $factoryObject = $factory ?? 'new \Mezzio\MiddlewareFactory(new \Mezzio\MiddlewareContainer($this))';

        $this->write('container', <<<PHP
            <?php
            return new class({$application}, {$throws}) implements \Psr\Container\ContainerInterface {
                public function __construct(private mixed \$app, private bool \$throw) {}
                public function get(string \$id): mixed {
                    if (\$this->throw) { throw new class('no such service') extends \RuntimeException implements \Psr\Container\NotFoundExceptionInterface {}; }
                    return match (\$id) {
                        '{$app}' => \$this->app,
                        '{$factoryId}' => {$factoryObject},
                        default => new \stdClass(),
                    };
                }
                public function has(string \$id): bool { return true; }
            };
            PHP);
    }
}
