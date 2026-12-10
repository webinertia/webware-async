<?php

declare(strict_types=1);

use WebwareTestIntegration\Async\Fixtures\Mezzio\FixtureConsole;

/**
 * Usage: php async.php async:start --port=N --workers=N
 */
require
    dirname(
        path  : __DIR__,
        levels: 4,
    ) . '/vendor/autoload.php';

exit(FixtureConsole::run());
