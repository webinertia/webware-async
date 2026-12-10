<?php

declare(strict_types=1);

namespace Webware\Async\Config;

use Psl\Exception\InvariantViolationException;
use Psl\Type;
use Psl\Type\TypeInterface;
use Webware\Async\ConfigProvider;

/**
 * The shape of the configuration under ConfigProvider::HTTP_SERVER.
 *
 * @internal
 */
final readonly class ServerConfigSchema
{
    /**
     * @throws InvariantViolationException
     */
    public static function bootstrap(): TypeInterface
    {
        return Type\shape([
            'autoload'  => Type\nullable(Type\non_empty_string()),
            'container' => Type\nullable(Type\non_empty_string()),
            'pipeline'  => Type\nullable(Type\non_empty_string()),
            'routes'    => Type\nullable(Type\non_empty_string()),
        ]);
    }

    /**
     * @throws InvariantViolationException
     */
    public static function create(): TypeInterface
    {
        $uint     = Type\uint();
        $nullUint = Type\nullable(Type\positive_int());
        $severity = self::literals('off', 'debug', 'info', 'warn', 'error');

        return Type\shape([
            ConfigProvider::LISTENERS              => Type\vec(
                Type\shape([
                    'host'     => Type\optional(Type\non_empty_string()),
                    'port'     => Type\optional(Type\int_range(
                        min: 1,
                        max: 65_535,
                    )),
                    'path'     => Type\optional(Type\non_empty_string()),
                    'protocol' => Type\optional(self::literals('http1', 'http2', 'http3', 'unix')),
                    'tls'      => Type\optional(Type\bool()),
                ]),
            ),
            ConfigProvider::WORKERS                => Type\union(
                Type\literal_scalar(ConfigProvider::WORKERS_AUTO),
                Type\positive_int(),
            ),
            ConfigProvider::MAX_WORKERS            => $nullUint,
            ConfigProvider::KEEP_ALIVE_TIMEOUT     => $uint,
            ConfigProvider::READ_TIMEOUT           => Type\nullable($uint),
            ConfigProvider::WRITE_TIMEOUT          => Type\nullable($uint),
            ConfigProvider::SHUTDOWN_TIMEOUT       => $uint,
            ConfigProvider::MAX_BODY_SIZE          => Type\positive_int(),
            ConfigProvider::MAX_CONNECTIONS        => $nullUint,
            ConfigProvider::MAX_INFLIGHT_REQUESTS  => $nullUint,
            ConfigProvider::BACKPRESSURE_TARGET_MS => $uint,
            ConfigProvider::COMPRESSION            => Type\shape([
                'enabled'    => Type\bool(),
                'level'      => Type\optional(Type\int_range(
                    min: 1,
                    max: 9,
                )),
                'brotli'     => Type\optional(Type\int_range(
                    min: 0,
                    max: 11,
                )),
                'zstd'       => Type\optional(Type\int_range(
                    min: 1,
                    max: 22,
                )),
                'min_size'   => Type\optional($uint),
                'mime_types' => Type\optional(Type\vec(Type\non_empty_string())),
            ]),
            ConfigProvider::TRUSTED_PROXIES        => Type\vec(Type\non_empty_string()),
            ConfigProvider::TLS                    => Type\nullable(Type\shape([
                'certificate' => Type\non_empty_string(),
                'private_key' => Type\non_empty_string(),
            ])),
            ConfigProvider::STATIC_MOUNTS          => Type\vec(self::staticMount()),
            ConfigProvider::HOT_RELOAD             => Type\shape([
                'enabled'     => Type\bool(),
                'paths'       => Type\vec(Type\non_empty_string()),
                'extensions'  => Type\vec(Type\non_empty_string()),
                'debounce_ms' => $uint,
                'max_hold_ms' => $uint,
            ]),
            ConfigProvider::STREAM_THRESHOLD       => Type\positive_int(),
            ConfigProvider::BOOTSTRAP              => self::bootstrap(),
            ConfigProvider::PID_FILE               => Type\non_empty_string(),
            ConfigProvider::RESET                  => Type\dict(Type\non_empty_string(), Type\non_empty_string()),
            ConfigProvider::LOG                    => Type\shape([
                'severity' => $severity,
                'sinks'    => Type\vec(Type\shape([
                    'type'     => self::literals('stderr', 'stdout', 'file'),
                    'format'   => Type\optional(self::literals('plain', 'logfmt', 'json', 'pretty')),
                    'category' => Type\optional(self::literals('app', 'access', 'all')),
                    'level'    => Type\optional($severity),
                    'path'     => Type\optional(Type\non_empty_string()),
                ])),
            ]),
        ]);
    }

    /**
     * @throws InvariantViolationException
     */
    public static function staticMount(): TypeInterface
    {
        return Type\shape([
            'prefix'        => Type\non_empty_string(),
            'root'          => Type\non_empty_string(),
            'index'         => Type\optional(Type\vec(Type\non_empty_string())),
            'on_missing'    => Type\optional(self::literals('next', 'not_found')),
            'dotfiles'      => Type\optional(self::literals('deny', 'allow', 'ignore')),
            'symlinks'      => Type\optional(self::literals('reject', 'follow', 'owner_match')),
            'precompressed' => Type\optional(Type\vec(Type\non_empty_string())),
            'etag'          => Type\optional(Type\bool()),
            'cache_control' => Type\optional(Type\non_empty_string()),
            'hide'          => Type\optional(Type\vec(Type\non_empty_string())),
            'mime_types'    => Type\optional(Type\dict(Type\non_empty_string(), Type\non_empty_string())),
        ]);
    }

    /**
     * @throws InvariantViolationException
     */
    private static function literals(string $first, string $second, string ...$rest): TypeInterface
    {
        $types = [Type\literal_scalar($first), Type\literal_scalar($second)];
        foreach ($rest as $value) {
            $types[] = Type\literal_scalar($value);
        }

        return Type\union(...$types);
    }
}
