<?php

declare(strict_types=1);

namespace WebwareTestIntegration\Async\Fixtures;

use Mezzio\Application;
use Mezzio\MiddlewareContainer;
use Mezzio\MiddlewareFactory;
use Override;
use Psr\Container\ContainerInterface;
use RuntimeException;

/**
 * Fixture container: the application service is the DescribingHandler and the middleware factory is the real one.
 */
final class FixtureContainer implements ContainerInterface
{
    /**
     * @throws RuntimeException
     */
    #[Override]
    public function get(string $id): mixed
    {
        return match ($id) {
            Application::class       => new DescribingHandler(),
            MiddlewareFactory::class => new MiddlewareFactory(new MiddlewareContainer($this)),
            default                  => throw new RuntimeException("No service \"{$id}\"."),
        };
    }

    #[Override]
    public function has(string $id): bool
    {
        return Application::class === $id || MiddlewareFactory::class === $id;
    }
}
