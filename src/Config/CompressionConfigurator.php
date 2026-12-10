<?php

declare(strict_types=1);

namespace Webware\Async\Config;

use TrueAsync\HttpServerConfig;
use TrueAsync\HttpServerException;

/**
 * @import-type Compression from ServerConfigValidator
 *
 * @internal
 */
final readonly class CompressionConfigurator
{
    /**
     * @param Compression $compression
     * @throws HttpServerException
     */
    public function configure(HttpServerConfig $config, array $compression): void
    {
        $config->setCompressionEnabled($compression['enabled']);

        $level = $compression['level'] ?? null;
        if (null !== $level) {
            $config->setCompressionLevel($level);
        }

        $brotli = $compression['brotli'] ?? null;
        if (null !== $brotli) {
            $config->setBrotliLevel($brotli);
        }

        $zstd = $compression['zstd'] ?? null;
        if (null !== $zstd) {
            $config->setZstdLevel($zstd);
        }

        $minSize = $compression['min_size'] ?? null;
        if (null !== $minSize) {
            $config->setCompressionMinSize($minSize);
        }

        $mimeTypes = $compression['mime_types'] ?? null;
        if (null !== $mimeTypes) {
            $config->setCompressionMimeTypes($mimeTypes);
        }
    }
}
