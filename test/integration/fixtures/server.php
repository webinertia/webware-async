<?php

declare(strict_types=1);

use Webware\Async\Bootstrap\WorkerBootstrap;
use Webware\Async\Config\ServerConfigFactory;
use Webware\Async\ConfigProvider;
use Webware\Async\Launcher\ServerLauncher;
use Webware\Async\PathResolver;
use Webware\Async\Server\TrueAsyncServerAdapter;

/**
 * Starts the launcher on 127.0.0.1 for the integration suite.
 *
 * Usage: php server.php <port> <workers> [container file]
 */
$root = dirname(
    path  : __DIR__,
    levels: 3,
);

require "{$root}/vendor/autoload.php";

[, $port, $workers] = $argv;

$resolver  = new PathResolver($root);
$bootstrap = [
    'autoload'  => "{$root}/vendor/autoload.php",
    'container' => $argv[3] ?? __DIR__ . '/container.php',
    'pipeline'  => __DIR__ . '/pipeline.php',
];

$launcher = new ServerLauncher(
    adapter      : new TrueAsyncServerAdapter(),
    configFactory: new ServerConfigFactory(),
    bootstrap    : new WorkerBootstrap(WorkerBootstrap::paths($bootstrap, $resolver)),
    paths        : $resolver,
    settings     : array_replace_recursive(ConfigProvider::defaults(), [
        ConfigProvider::LISTENERS        => [['host' => '127.0.0.1', 'port' => (int) $port]],
        ConfigProvider::WORKERS          => (int) $workers,
        ConfigProvider::BOOTSTRAP        => $bootstrap,
        ConfigProvider::STREAM_THRESHOLD => 1024,
        ConfigProvider::LOG              => ['severity' => 'off'],
    ]),
);

exit($launcher->launch());
