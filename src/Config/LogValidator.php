<?php

declare(strict_types=1);

namespace Webware\Async\Config;

use Webware\Async\Exception\ConfigurationException;

use function array_key_exists;
use function count;
use function in_array;
use function sprintf;

/**
 * @type Sink = array{type: string, format?: string, category?: string, level?: string, path?: string}
 * @type Log = array{severity: string, sinks: list<Sink>}
 *
 * @internal
 */
final readonly class LogValidator
{
    public const array SEVERITIES = ['off', 'debug', 'info', 'warn', 'error'];

    private const array TYPES = ['stderr', 'stdout', 'file'];

    private const array FORMATS = ['plain', 'logfmt', 'json', 'pretty'];

    private const array CATEGORIES = ['app', 'access', 'all'];

    private const int MAX_SINKS = 8;

    /**
     * @param Log $log
     * @throws ConfigurationException
     */
    public function validate(array $log): void
    {
        if (! in_array($log['severity'], self::SEVERITIES, strict: true)) {
            throw new ConfigurationException(sprintf('Unknown log severity "%s".', $log['severity']));
        }

        if (count($log['sinks']) > self::MAX_SINKS) {
            throw new ConfigurationException(sprintf('At most %d log sinks are allowed.', self::MAX_SINKS));
        }

        foreach ($log['sinks'] as $index => $sink) {
            $this->sink($index, $sink);
        }
    }

    /**
     * @param list<string> $allowed
     * @throws ConfigurationException
     */
    private function oneOf(int $index, string $field, ?string $value, array $allowed): void
    {
        if (null !== $value && ! in_array($value, $allowed, strict: true)) {
            throw new ConfigurationException(sprintf('Log sink %d: unknown %s "%s".', $index, $field, $value));
        }
    }

    /**
     * @param Sink $sink
     * @throws ConfigurationException
     */
    private function sink(int $index, array $sink): void
    {
        if (! in_array($sink['type'], self::TYPES, strict: true)) {
            throw new ConfigurationException(sprintf(
                'Log sink %d: type "%s" is not allowed under a worker pool (use stderr, stdout or file).',
                $index,
                $sink['type'],
            ));
        }

        if ('file' === $sink['type'] && ! array_key_exists('path', $sink)) {
            throw new ConfigurationException(sprintf('Log sink %d: a file sink needs a path.', $index));
        }

        $this->oneOf($index, 'format', $sink['format'] ?? null, self::FORMATS);
        $this->oneOf($index, 'category', $sink['category'] ?? null, self::CATEGORIES);
        $this->oneOf($index, 'level', $sink['level'] ?? null, self::SEVERITIES);
    }
}
