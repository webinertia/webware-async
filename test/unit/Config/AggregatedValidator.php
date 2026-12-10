<?php

declare(strict_types=1);

namespace WebwareTest\Async\Config;

use Psl\Exception\InvariantViolationException;
use Webware\Async\Config\ServerConfigValidator;
use Webware\Async\ConfigProvider;
use Webware\Async\Exception\ConfigurationException;

use function array_replace_recursive;

/**
 * Validates configuration the way the application provides it: after the config aggregator has merged an
 * application's settings over the provider defaults.
 */
final readonly class AggregatedValidator
{
    private ServerConfigValidator $validator;

    public function __construct()
    {
        $this->validator = new ServerConfigValidator();
    }

    /**
     * @param array<string, mixed> $application the settings an application adds to the provider defaults
     * @return array<string, mixed>
     * @throws ConfigurationException
     * @throws InvariantViolationException
     */
    public function validate(array $application): array
    {
        return $this->validator->validate(array_replace_recursive(ConfigProvider::defaults(), $application));
    }

    /**
     * @param array<string, mixed> $config the complete configuration
     * @throws ConfigurationException
     * @throws InvariantViolationException
     */
    public function validateComplete(array $config): void
    {
        $this->validator->validate($config);
    }
}
