<?php

declare(strict_types=1);

namespace Webware\Async\Config;

use TrueAsync\HttpServerConfig;
use TrueAsync\HttpServerException;
use TrueAsync\LogSeverity;
use Webware\Async\Exception\ConfigurationException;

use function sprintf;

/**
 * @import-type Log from LogValidator
 * @import-type Sink from LogValidator
 *
 * @internal
 */
final readonly class LogConfigurator
{
    /**
     * @param Log $log
     * @throws ConfigurationException
     * @throws HttpServerException
     */
    public function configure(HttpServerConfig $config, array $log): void
    {
        $severity = $this->severity($log['severity']);

        $config->setLogSeverity($severity);

        $sinks = [];
        foreach ($log['sinks'] as $sink) {
            $sinks[] = $this->sink($sink, $severity);
        }

        $config->setLogSinks($sinks);
    }

    /**
     * @throws ConfigurationException
     */
    private function severity(string $name): LogSeverity
    {
        return match ($name) {
            'off'   => LogSeverity::OFF,
            'debug' => LogSeverity::DEBUG,
            'info'  => LogSeverity::INFO,
            'warn'  => LogSeverity::WARN,
            'error' => LogSeverity::ERROR,
            default => throw new ConfigurationException(sprintf('Unknown log severity "%s".', $name)),
        };
    }

    /**
     * @param Sink $sink
     * @return array<string, mixed>
     * @throws ConfigurationException
     */
    private function sink(array $sink, LogSeverity $default): array
    {
        $level = $sink['level'] ?? null;

        $spec = [
            'type'     => $sink['type'],
            'format'   => $sink['format'] ?? 'pretty',
            'category' => $sink['category'] ?? 'app',
            'level'    => null === $level ? $default : $this->severity($level),
        ];

        $path = $sink['path'] ?? null;
        if (null !== $path) {
            $spec['path'] = $path;
        }

        return $spec;
    }
}
