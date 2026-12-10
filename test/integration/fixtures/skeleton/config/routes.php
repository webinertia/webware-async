<?php

declare(strict_types=1);

use Mezzio\Application;
use Mezzio\MiddlewareFactory;
use Psr\Container\ContainerInterface;
use WebwareTestIntegration\Async\Fixtures\Mezzio\Routes;

return static function (Application $app, MiddlewareFactory $factory, ContainerInterface $container): void {
    Routes::register($app);
};
