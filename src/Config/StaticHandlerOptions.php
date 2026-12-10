<?php

declare(strict_types=1);

namespace Webware\Async\Config;

use TrueAsync\HttpServerException;
use TrueAsync\StaticHandler;

/**
 * The optional settings of a static mount.
 *
 * @import-type StaticMount from StaticMountValidator
 *
 * @internal
 */
final readonly class StaticHandlerOptions
{
    /**
     * @param StaticMount $mount
     * @throws HttpServerException
     */
    public function apply(StaticHandler $handler, array $mount): void
    {
        $this->lists($handler, $mount);
        $this->content($handler, $mount);
    }

    /**
     * @param StaticMount $mount
     * @throws HttpServerException
     */
    private function content(StaticHandler $handler, array $mount): void
    {
        $etag = $mount['etag'] ?? null;
        if (null !== $etag) {
            $handler->setEtagEnabled($etag);
        }

        $cacheControl = $mount['cache_control'] ?? null;
        if (null !== $cacheControl) {
            $handler->setCacheControl($cacheControl);
        }

        foreach ($mount['mime_types'] ?? [] as $extension => $contentType) {
            $handler->setMimeType($extension, $contentType);
        }
    }

    /**
     * @param StaticMount $mount
     * @throws HttpServerException
     */
    private function lists(StaticHandler $handler, array $mount): void
    {
        $index = $mount['index'] ?? null;
        if (null !== $index) {
            [] === $index ? $handler->disableIndex() : $handler->setIndexFiles(...$index);
        }

        $setters = [
            'precompressed' => $handler->enablePrecompressed(...),
            'hide'          => $handler->hide(...),
        ];

        foreach ($setters as $key => $setter) {
            $values = $mount[$key] ?? null;
            if (null !== $values) {
                $setter(...$values);
            }
        }
    }
}
