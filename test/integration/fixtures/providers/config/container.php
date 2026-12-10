<?php

declare(strict_types=1);

use Mezzio\Application;
use WebwareTestIntegration\Async\Fixtures\Mezzio\ContainerBuilder;
use WebwareTestIntegration\Async\Fixtures\Mezzio\RoutesDelegator;

return ContainerBuilder::build([
    'dependencies' => [
        'invokables' => [RoutesDelegator::class => RoutesDelegator::class],
        'delegators' => [Application::class => [RoutesDelegator::class]],
    ],
]);
