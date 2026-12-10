<?php

declare(strict_types=1);

namespace WebwareTestIntegration\Async\Fixtures\Mezzio;

use Mezzio\Application;
use Psr\Container\ContainerInterface;

/**
 * Applies the routes when the container builds the application, the way Webware route providers do, so the
 * application has no routes file.
 */
final readonly class RoutesDelegator
{
    /**
     * @param callable(): Application $callback
     */
    public function __invoke(ContainerInterface $container, string $name, callable $callback): Application
    {
        $app = $callback();
        Routes::register($app);

        return $app;
    }
}
