<?php

declare(strict_types=1);

namespace Webware\Async\Server;

use Closure;
use Webware\Async\Exception\ExtensionNotLoadedException;

use function extension_loaded;
use function implode;
use function sprintf;

final readonly class ExtensionGuard
{
    private const array REQUIRED = ['true_async', 'true_async_server'];

    /**
     * @param (Closure(string): bool)|null $isLoaded defaults to extension_loaded()
     */
    public function __construct(
        private ?Closure $isLoaded = null,
    ) {}

    /**
     * @throws ExtensionNotLoadedException
     */
    public function assertLoaded(): void
    {
        $isLoaded = $this->isLoaded ?? extension_loaded(...);

        $missing = [];
        foreach (self::REQUIRED as $extension) {
            if ($isLoaded($extension)) {
                continue;
            }

            $missing[] = $extension;
        }

        if ([] !== $missing) {
            throw new ExtensionNotLoadedException(sprintf(
                'The PHP extension(s) %s must be loaded to run the TrueAsync server. Use a TrueAsync PHP build, for example the trueasync/php-true-async image.',
                implode(', ', $missing),
            ));
        }
    }
}
