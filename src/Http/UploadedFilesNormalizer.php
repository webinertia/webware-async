<?php

declare(strict_types=1);

namespace Webware\Async\Http;

use Psr\Http\Message\UploadedFileInterface;
use TrueAsync\UploadedFile;

final readonly class UploadedFilesNormalizer
{
    /**
     * @param array<array-key, UploadedFile|array<array-key, mixed>> $files
     * @return array<array-key, UploadedFileInterface|array<array-key, mixed>>
     */
    public function normalize(array $files): array
    {
        $normalized = [];

        foreach ($files as $name => $file) {
            if ($file instanceof UploadedFile) {
                $normalized[$name] = new UploadedFileAdapter($file);
                continue;
            }

            /** @var array<array-key, UploadedFile|array<array-key, mixed>> $file */
            $normalized[$name] = $this->normalize($file);
        }

        return $normalized;
    }
}
