<?php

declare(strict_types=1);

namespace WebwareTestIntegration\Async\Fixtures\Mezzio;

use Symfony\Component\Console\Application;
use Webware\Async\Console\AsyncStartCommand;

use function getcwd;

/**
 * Console entry of the fixture applications: runs from a fixture directory and builds its container.
 */
final readonly class FixtureConsole
{
    public static function run(): int
    {
        /** @var \Psr\Container\ContainerInterface $container */
        $container = require getcwd() . '/config/container.php';

        /** @var AsyncStartCommand $command */
        $command = $container->get(AsyncStartCommand::class);

        $application = new Application('webware-async fixture');
        $application->addCommand($command);

        return $application->run();
    }
}
