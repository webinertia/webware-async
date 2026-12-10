<?php

declare(strict_types=1);

namespace Webware\Async\Config;

use Psl\Filesystem;
use TrueAsync\HttpServerException;
use TrueAsync\StaticDotfiles;
use TrueAsync\StaticHandler;
use TrueAsync\StaticOnMissing;
use TrueAsync\StaticSymlinks;
use Webware\Async\Exception\ConfigurationException;
use Webware\Async\PathResolver;

use function sprintf;

/**
 * Builds the extension's StaticHandler for each mount. The extension serves the files itself, so a request for a
 * file never reaches the PSR-7 pipeline.
 *
 * @import-type StaticMount from StaticMountValidator
 *
 * @internal
 */
final readonly class StaticMountConfigurator
{
    private const array ON_MISSING = [
        'next'      => StaticOnMissing::NEXT,
        'not_found' => StaticOnMissing::NOT_FOUND,
    ];

    private const array DOTFILES = [
        'deny'   => StaticDotfiles::DENY,
        'allow'  => StaticDotfiles::ALLOW,
        'ignore' => StaticDotfiles::IGNORE,
    ];

    private const array SYMLINKS = [
        'reject'      => StaticSymlinks::REJECT,
        'follow'      => StaticSymlinks::FOLLOW,
        'owner_match' => StaticSymlinks::OWNER_MATCH,
    ];

    /**
     * @param list<StaticMount> $mounts
     * @return list<StaticHandler>
     * @throws ConfigurationException
     * @throws HttpServerException
     */
    public function handlers(array $mounts, PathResolver $paths): array
    {
        $handlers = [];

        foreach ($mounts as $index => $mount) {
            $root = $paths->absolute($mount['root']);
            if (! Filesystem\is_directory($root)) {
                throw new ConfigurationException(sprintf(
                    'Static mount %d: the root "%s" is not a directory.',
                    $index,
                    $root,
                ));
            }

            $handlers[] = $this->handler($mount, $root);
        }

        return $handlers;
    }

    /**
     * @param StaticMount $mount
     * @throws HttpServerException
     */
    private function handler(array $mount, string $root): StaticHandler
    {
        $handler = new StaticHandler($mount['prefix'], $root);

        $handler->setOnMissing(self::ON_MISSING[$mount['on_missing'] ?? 'next']);
        $handler->setDotfilePolicy(self::DOTFILES[$mount['dotfiles'] ?? 'deny']);
        $handler->setSymlinkPolicy(self::SYMLINKS[$mount['symlinks'] ?? 'reject']);

        new StaticHandlerOptions()->apply($handler, $mount);

        return $handler;
    }
}
