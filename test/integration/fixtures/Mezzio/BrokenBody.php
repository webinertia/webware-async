<?php

declare(strict_types=1);

namespace WebwareTestIntegration\Async\Fixtures\Mezzio;

use Override;
use Psr\Http\Message\StreamInterface;
use RuntimeException;

use const SEEK_SET;

/**
 * A body that yields one chunk and then fails, which is how a body fails mid-write rather than before it.
 */
final class BrokenBody implements StreamInterface
{
    private bool $read = false;

    public function __construct(
        private readonly string $chunk = 'first chunk',
    ) {}

    #[Override]
    public function close(): void {}

    #[Override]
    public function detach(): mixed
    {
        return null;
    }

    #[Override]
    public function eof(): bool
    {
        return false;
    }

    #[Override]
    public function getContents(): string
    {
        throw new RuntimeException('The body failed while it was being written.');
    }

    #[Override]
    public function getMetadata(?string $key = null): mixed
    {
        return null;
    }

    #[Override]
    public function getSize(): ?int
    {
        return null;
    }

    #[Override]
    public function isReadable(): bool
    {
        return true;
    }

    #[Override]
    public function isSeekable(): bool
    {
        return false;
    }

    #[Override]
    public function isWritable(): bool
    {
        return false;
    }

    /**
     * @throws RuntimeException once the first chunk has been handed out
     */
    #[Override]
    public function read(int $length): string
    {
        if ($this->read) {
            throw new RuntimeException('The body failed while it was being written.');
        }

        $this->read = true;

        return $this->chunk;
    }

    #[Override]
    public function rewind(): void {}

    #[Override]
    public function seek(int $offset, int $whence = SEEK_SET): void {}

    #[Override]
    public function tell(): int
    {
        return 0;
    }

    #[Override]
    public function write(string $string): int
    {
        throw new RuntimeException('The body is not writable.');
    }

    #[Override]
    public function __toString(): string
    {
        return $this->chunk;
    }
}
