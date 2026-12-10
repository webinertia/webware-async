<?php

declare(strict_types=1);

namespace Webware\Async\Config;

use Webware\Async\Exception\ConfigurationException;

use function array_key_exists;
use function sprintf;
use function str_ends_with;
use function str_starts_with;

/**
 * @type StaticMount = array{
 *     prefix: non-empty-string,
 *     root: non-empty-string,
 *     index?: list<non-empty-string>,
 *     on_missing?: 'next'|'not_found',
 *     dotfiles?: 'deny'|'allow'|'ignore',
 *     symlinks?: 'reject'|'follow'|'owner_match',
 *     precompressed?: list<non-empty-string>,
 *     etag?: bool,
 *     cache_control?: non-empty-string,
 *     hide?: list<non-empty-string>,
 *     mime_types?: array<non-empty-string, non-empty-string>,
 * }
 *
 * @internal
 */
final readonly class StaticMountValidator
{
    /**
     * @param list<StaticMount> $mounts
     * @throws ConfigurationException
     */
    public function validate(array $mounts): void
    {
        $seen = [];

        foreach ($mounts as $index => $mount) {
            $prefix = $mount['prefix'];

            if (! str_starts_with($prefix, '/') || ! str_ends_with($prefix, '/')) {
                throw new ConfigurationException(sprintf(
                    'Static mount %d: the prefix "%s" must start and end with a slash.',
                    $index,
                    $prefix,
                ));
            }

            if (array_key_exists($prefix, $seen)) {
                throw new ConfigurationException(sprintf(
                    'Static mount %d: the prefix "%s" is used twice.',
                    $index,
                    $prefix,
                ));
            }

            $seen[$prefix] = true;
        }
    }
}
