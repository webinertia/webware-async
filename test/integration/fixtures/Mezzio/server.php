<?php

declare(strict_types=1);

use Mezzio\Application;
use Mezzio\MiddlewareFactory;
use Psl\Type;
use Psr\Container\ContainerInterface;

/**
 * Front controller for the PHP built-in server, so the same fixtures can be compared against a plain PHP runtime.
 *
 * Usage: php -S 127.0.0.1:PORT server.php, with the fixture application as the working directory.
 */
require
    dirname(
        path  : __DIR__,
        levels: 4,
    ) . '/vendor/autoload.php';

/** @var ContainerInterface $container */
$container = require getcwd() . '/config/container.php';

$app     = Type\instance_of(Application::class)->assert($container->get(Application::class));
$factory = Type\instance_of(MiddlewareFactory::class)->assert($container->get(MiddlewareFactory::class));

(require getcwd() . '/config/pipeline.php')($app, $factory, $container);
(require getcwd() . '/config/routes.php')($app, $factory, $container);

$app->run();
