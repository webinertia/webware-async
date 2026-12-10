<?php

declare(strict_types=1);

namespace Webware\Async\Config;

use Webware\Async\Exception\ConfigurationException;

use function array_key_exists;
use function count;
use function sprintf;

/**
 * The value sets (severity, sink type, format, category) are enforced by ServerConfigSchema. This class holds the
 * rules that cross fields or count entries.
 *
 * @type Sink = array{type: 'stderr'|'stdout'|'file', format?: string, category?: string, level?: string, path?: string}
 * @type Log = array{severity: 'off'|'debug'|'info'|'warn'|'error', sinks: list<Sink>}
 *
 * @internal
 */
final readonly class LogValidator
{
    private const int MAX_SINKS = 8;

    /**
     * @param Log $log
     * @throws ConfigurationException
     */
    public function validate(array $log): void
    {
        if (count($log['sinks']) > self::MAX_SINKS) {
            throw new ConfigurationException(sprintf('At most %d log sinks are allowed.', self::MAX_SINKS));
        }

        foreach ($log['sinks'] as $index => $sink) {
            if ('file' === $sink['type'] && ! array_key_exists('path', $sink)) {
                throw new ConfigurationException(sprintf('Log sink %d: a file sink needs a path.', $index));
            }
        }
    }
}
