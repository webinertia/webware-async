<?php

declare(strict_types=1);

namespace WebwareTestIntegration\Async\Fixtures;

use Mezzio\Application;
use Override;
use Psr\Container\ContainerInterface;
use stdClass;

/**
 * Fixture container: the application service is the DescribingHandler, everything else is an empty object.
 */
final class FixtureContainer implements ContainerInterface
{
    #[Override]
    public function get(string $id): mixed
    {
        return Application::class === $id ? new DescribingHandler() : new stdClass();
    }

    #[Override]
    public function has(string $id): bool
    {
        return true;
    }
}
