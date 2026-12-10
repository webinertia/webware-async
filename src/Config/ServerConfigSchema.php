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
    public static function create(): TypeInterface
    {
        $uint     = Type\uint();
        $nullUint = Type\nullable(Type\positive_int());

        return Type\shape([
            ConfigProvider::LISTENERS              => Type\non_empty_vec(
                Type\shape([
                    'host'     => Type\optional(Type\non_empty_string()),
                    'port'     => Type\optional(Type\int_range(
                        min: 1,
                        max: 65_535,
                    )),
                    'path'     => Type\optional(Type\non_empty_string()),
                    'protocol' => Type\optional(Type\string()),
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
            ConfigProvider::STATIC_MOUNTS          => Type\vec(Type\mixed_dict()),
            ConfigProvider::HOT_RELOAD             => Type\shape([
                'enabled'     => Type\bool(),
                'paths'       => Type\vec(Type\non_empty_string()),
                'extensions'  => Type\non_empty_vec(Type\non_empty_string()),
                'debounce_ms' => $uint,
                'max_hold_ms' => $uint,
            ]),
            ConfigProvider::STREAM_THRESHOLD       => Type\positive_int(),
            ConfigProvider::BOOTSTRAP              => Type\shape([
                'autoload'  => Type\nullable(Type\non_empty_string()),
                'container' => Type\nullable(Type\non_empty_string()),
                'pipeline'  => Type\nullable(Type\non_empty_string()),
                'routes'    => Type\nullable(Type\non_empty_string()),
            ]),
            ConfigProvider::PID_FILE               => Type\non_empty_string(),
            ConfigProvider::RESET                  => Type\dict(Type\non_empty_string(), Type\non_empty_string()),
            ConfigProvider::LOG                    => Type\shape([
                'severity' => Type\string(),
                'sinks'    => Type\vec(Type\shape([
                    'type'     => Type\string(),
                    'format'   => Type\optional(Type\string()),
                    'category' => Type\optional(Type\string()),
                    'level'    => Type\optional(Type\string()),
                    'path'     => Type\optional(Type\non_empty_string()),
                ])),
            ]),
        ]);
    }
}
