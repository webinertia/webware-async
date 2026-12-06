<?php

declare(strict_types=1);

namespace Webware\Async\Http;

use function str_contains;
use function str_starts_with;
use function strpos;
use function substr;

final readonly class HostHeader
{
    private function __construct(
        public string $name,
        public ?int $port,
    ) {}

    public static function fromString(string $host): self
    {
        if (str_starts_with($host, '[')) {
            $end = strpos(
                haystack: $host,
                needle  : ']',
            );

            if (false !== $end) {
                $rest = substr(
                    string: $host,
                    offset: $end + 1,
                );

                return new self(
                    substr(
                        string: $host,
                        offset: 0,
                        length: $end + 1,
                    ),
                    str_starts_with($rest, ':')
                        ? (int) substr(
                            string: $rest,
                            offset: 1,
                        )
                        : null,
                );
            }
        }

        if (! str_contains($host, ':')) {
            return new self($host, null);
        }

        $separator = strpos(
            haystack: $host,
            needle  : ':',
        );

        if (false === $separator) {
            return new self($host, null);
        }

        return new self(
            substr(
                string: $host,
                offset: 0,
                length: $separator,
            ),
            (int) substr(
                string: $host,
                offset: $separator + 1,
            ),
        );
    }

    public function portFor(string $scheme): int
    {
        if (null !== $this->port) {
            return $this->port;
        }

        return 'https' === $scheme ? 443 : 80;
    }
}
