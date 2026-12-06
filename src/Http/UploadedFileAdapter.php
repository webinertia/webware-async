<?php

declare(strict_types=1);

namespace Webware\Async\Http;

use Laminas\Diactoros\Exception\InvalidArgumentException;
use Laminas\Diactoros\Stream;
use Override;
use Psr\Http\Message\StreamInterface;
use Psr\Http\Message\UploadedFileInterface;
use RuntimeException;
use TrueAsync\UploadedFile;

use function is_resource;

/**
 * Adapts the TrueAsync uploaded file to the PSR-7 contract.
 */
final readonly class UploadedFileAdapter implements UploadedFileInterface
{
    public function __construct(
        private UploadedFile $file,
    ) {}

    #[Override]
    public function getClientFilename(): ?string
    {
        return $this->file->getClientFilename();
    }

    #[Override]
    public function getClientMediaType(): ?string
    {
        return $this->file->getClientMediaType();
    }

    #[Override]
    public function getError(): int
    {
        return $this->file->getError();
    }

    #[Override]
    public function getSize(): ?int
    {
        return $this->file->getSize();
    }

    /**
     * @throws InvalidArgumentException
     * @throws RuntimeException
     */
    #[Override]
    public function getStream(): StreamInterface
    {
        $resource = $this->file->getStream();

        if (! is_resource($resource)) {
            throw new RuntimeException('The uploaded file stream is not available.');
        }

        return new Stream($resource);
    }

    #[Override]
    public function moveTo(string $targetPath): void
    {
        $this->file->moveTo($targetPath);
    }
}
