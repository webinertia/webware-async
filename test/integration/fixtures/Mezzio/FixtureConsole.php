<?php

declare(strict_types=1);

namespace WebwareTestIntegration\Async\Fixtures\Mezzio;

use Symfony\Component\Console\Application;
use Symfony\Component\Console\Command\Command;
use Webware\Async\Console\AsyncReloadCommand;
use Webware\Async\Console\AsyncStartCommand;
use Webware\Async\Console\AsyncStatusCommand;
use Webware\Async\Console\AsyncStopCommand;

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

        $application = new Application('webware-async fixture');
        foreach ([
            AsyncStartCommand::class,
            AsyncStopCommand::class,
            AsyncReloadCommand::class,
            AsyncStatusCommand::class,
        ] as $name) {
            /** @var Command $command */
            $command = $container->get($name);
            $application->addCommand($command);
        }

        return $application->run();
    }
}
