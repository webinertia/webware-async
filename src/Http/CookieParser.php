<?php

declare(strict_types=1);

namespace Webware\Async\Http;

use function explode;
use function str_contains;
use function strpos;
use function substr;
use function trim;
use function urldecode;

final readonly class CookieParser
{
    /**
     * @return array<string, string>
     */
    public function parse(?string $header): array
    {
        if (null === $header || '' === $header) {
            return [];
        }

        $cookies = [];

        foreach (explode(';', $header) as $pair) {
            $pair = trim($pair);

            if ('' === $pair || ! str_contains($pair, '=')) {
                continue;
            }

            $separator = strpos(
                haystack: $pair,
                needle  : '=',
            );

            if (false === $separator) {
                continue;
            }

            $name = substr(
                string: $pair,
                offset: 0,
                length: $separator,
            );
            $value = substr(
                string: $pair,
                offset: $separator + 1,
            );

            $cookies[urldecode(trim($name))] = urldecode(trim($value));
        }

        return $cookies;
    }
}
