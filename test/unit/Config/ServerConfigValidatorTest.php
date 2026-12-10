<?php

declare(strict_types=1);

namespace WebwareTest\Async\Config;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Webware\Async\Config\ServerConfigValidator;
use Webware\Async\ConfigProvider;
use Webware\Async\Exception\ConfigurationException;

use function array_fill;

#[CoversClass(ServerConfigValidator::class)]
final class ServerConfigValidatorTest extends TestCase
{
    private AggregatedValidator $validator;

    /**
     * @return iterable<string, array{array<string, mixed>, string}>
     */
    public static function invalidLogSettings(): iterable
    {
        yield 'severity' => [['severity' => 'notice'], 'at path "log.severity"'];
        yield 'stream sink' => [['sinks' => [['type' => 'stream']]], 'at path "log.sinks.0.type"'];
        yield 'file without path' => [['sinks' => [['type' => 'file']]], 'a file sink needs a path'];
        yield 'format' => [['sinks' => [['type' => 'stderr', 'format' => 'xml']]], 'at path "log.sinks.0.format"'];
        yield 'category' => [['sinks' => [['type' => 'stderr', 'category' => 'x']]], 'at path "log.sinks.0.category"'];
        yield 'level' => [['sinks' => [['type' => 'stderr', 'level' => 'loud']]], 'at path "log.sinks.0.level"'];
        yield 'too many sinks' => [
            ['sinks' => array_fill(
                start_index: 0,
                count      : 9,
                value      : ['type' => 'stderr'],
            )],
            'At most 8 log sinks',
        ];
    }

    /**
     * @return iterable<string, array{array<string, mixed>}>
     */
    public static function invalidMounts(): iterable
    {
        yield 'no root' => [['prefix' => '/a/']];
        yield 'dotfile policy' => [['prefix' => '/a/', 'root' => 'r', 'dotfiles' => 'maybe']];
        yield 'symlink policy' => [['prefix' => '/a/', 'root' => 'r', 'symlinks' => 'x']];
        yield 'missing policy' => [['prefix' => '/a/', 'root' => 'r', 'on_missing' => 'redirect']];
        yield 'etag' => [['prefix' => '/a/', 'root' => 'r', 'etag' => 'yes']];
        yield 'unknown key' => [['prefix' => '/a/', 'root' => 'r', 'surprise' => 1]];
    }

    /**
     * @return iterable<string, array{array<string, mixed>}>
     */
    public static function invalidValues(): iterable
    {
        yield 'workers zero' => [[ConfigProvider::WORKERS => 0]];
        yield 'workers text' => [[ConfigProvider::WORKERS => 'many']];
        yield 'port zero' => [[ConfigProvider::LISTENERS => [['port' => 0]]]];
        yield 'port too high' => [[ConfigProvider::LISTENERS => [['port' => 65_536]]]];
        yield 'negative timeout' => [[ConfigProvider::KEEP_ALIVE_TIMEOUT => -1]];
        yield 'zero body size' => [[ConfigProvider::MAX_BODY_SIZE => 0]];
        yield 'zero max workers' => [[ConfigProvider::MAX_WORKERS => 0]];
        yield 'zero max connections' => [[ConfigProvider::MAX_CONNECTIONS => 0]];
        yield 'compression level' => [[ConfigProvider::COMPRESSION => ['enabled' => true, 'level' => 10]]];
        yield 'empty proxy' => [[ConfigProvider::TRUSTED_PROXIES => ['']]];
        yield 'tls missing key' => [[ConfigProvider::TLS => ['certificate' => 'c.pem']]];
        yield 'zero stream threshold' => [[ConfigProvider::STREAM_THRESHOLD => 0]];
        yield 'empty pid file' => [[ConfigProvider::PID_FILE => '']];
        yield 'reset not a map' => [[ConfigProvider::RESET => ['a']]];
        yield 'unknown key' => [['surprise' => true]];
    }

    #[Test]
    public function aPrefixCannotBeMountedTwice(): void
    {
        $this->expectException(ConfigurationException::class);
        $this->expectExceptionMessage('is used twice');

        $this->validator->validate([
            ConfigProvider::STATIC_MOUNTS => [
                ['prefix' => '/assets/', 'root' => 'a'],
                ['prefix' => '/assets/', 'root' => 'b'],
            ],
        ]);
    }

    #[Test]
    public function aPrefixMustEndWithASlash(): void
    {
        $this->expectException(ConfigurationException::class);
        $this->expectExceptionMessage('must start and end with a slash');

        $this->validator->validate([
            ConfigProvider::STATIC_MOUNTS => [['prefix' => '/assets', 'root' => 'public']],
        ]);
    }

    #[Test]
    public function aPrefixMustStartAndEndWithASlash(): void
    {
        $this->expectException(ConfigurationException::class);
        $this->expectExceptionMessage('must start and end with a slash');

        $this->validator->validate([
            ConfigProvider::STATIC_MOUNTS => [['prefix' => 'assets/', 'root' => 'public']],
        ]);
    }

    #[Test]
    public function configuredListsReplaceTheListDefaults(): void
    {
        $valid = $this->validator->validate([
            ConfigProvider::HOT_RELOAD => ['extensions' => ['php', 'inc']],
            ConfigProvider::LOG        => ['sinks' => [['type' => 'stdout']]],
        ]);

        static::assertSame(['php', 'inc'], $valid[ConfigProvider::HOT_RELOAD]['extensions']);
        static::assertSame([['type' => 'stdout']], $valid[ConfigProvider::LOG]['sinks']);
    }

    #[Test]
    public function doesNotFillInMissingSettingsItself(): void
    {
        $this->expectException(ConfigurationException::class);
        $this->expectExceptionMessage('Invalid "http-server" configuration');

        $this->validator->validateComplete([]);
    }

    #[Test]
    public function duplicateListenersAreRejected(): void
    {
        $this->expectException(ConfigurationException::class);
        $this->expectExceptionMessage('already listened on');

        $this->validator->validate([
            ConfigProvider::LISTENERS => [['port' => 8080], ['port' => 8080]],
        ]);
    }

    #[Test]
    public function emptyConfigurationYieldsTheDefaults(): void
    {
        $valid = $this->validator->validate([]);

        static::assertSame(1, $valid[ConfigProvider::WORKERS]);
        static::assertSame(
            [['host' => '0.0.0.0', 'port' => 8080, 'path' => null, 'protocol' => 'http1', 'tls' => false]],
            $valid[ConfigProvider::LISTENERS],
        );
        static::assertSame(['php'], $valid[ConfigProvider::HOT_RELOAD]['extensions']);
        static::assertSame([['type' => 'stderr', 'format' => 'pretty']], $valid[ConfigProvider::LOG]['sinks']);
    }

    #[Test]
    public function exactlyEightSinksAreAllowed(): void
    {
        $valid = $this->validator->validate([
            ConfigProvider::LOG => ['sinks' => array_fill(
                start_index: 0,
                count      : 8,
                value      : ['type' => 'stderr'],
            )],
        ]);

        static::assertCount(8, $valid[ConfigProvider::LOG]['sinks']);
    }

    #[Test]
    public function hotReloadExtensionsMustBeUnique(): void
    {
        $this->expectException(ConfigurationException::class);
        $this->expectExceptionMessage('duplicates');

        $this->validator->validate([ConfigProvider::HOT_RELOAD => ['extensions' => ['php', 'php']]]);
    }

    #[Test]
    public function hotReloadNeedsPathsWhenEnabled(): void
    {
        $this->expectException(ConfigurationException::class);
        $this->expectExceptionMessage('"paths" is empty');

        $this->validator->validate([ConfigProvider::HOT_RELOAD => ['enabled' => true]]);
    }

    #[Test]
    public function http3ImpliesTlsAndNeedsACertificate(): void
    {
        $this->expectException(ConfigurationException::class);
        $this->expectExceptionMessage('needs TLS');

        $this->validator->validate([ConfigProvider::LISTENERS => [['protocol' => 'http3', 'port' => 8443]]]);
    }

    #[Test]
    public function http3ListenerIsMarkedTlsWhenACertificateIsConfigured(): void
    {
        $valid = $this->validator->validate([
            ConfigProvider::LISTENERS => [['protocol' => 'http3', 'port' => 8443, 'tls' => false]],
            ConfigProvider::TLS       => ['certificate' => 'c.pem', 'private_key' => 'k.pem'],
        ]);

        static::assertTrue($valid[ConfigProvider::LISTENERS][0]['tls']);
    }

    /**
     * @param array<string, mixed> $log
     */
    #[Test]
    #[DataProvider('invalidLogSettings')]
    public function invalidLogSettingsAreRejected(array $log, string $message): void
    {
        $this->expectException(ConfigurationException::class);
        $this->expectExceptionMessage($message);

        $this->validator->validate([ConfigProvider::LOG => $log]);
    }

    /**
     * @param array<string, mixed> $mount
     */
    #[Test]
    #[DataProvider('invalidMounts')]
    public function invalidStaticMountSettingsAreRejected(array $mount): void
    {
        $this->expectException(ConfigurationException::class);
        $this->expectExceptionMessage('static');

        $this->validator->validate([ConfigProvider::STATIC_MOUNTS => [$mount]]);
    }

    #[Test]
    public function tlsListenerNeedsTlsSettings(): void
    {
        $this->expectException(ConfigurationException::class);
        $this->expectExceptionMessage('Listener 0 needs TLS');

        $this->validator->validate([ConfigProvider::LISTENERS => [['tls' => true]]]);
    }

    #[Test]
    public function tlsListenerPassesWithTlsSettings(): void
    {
        $valid = $this->validator->validate([
            ConfigProvider::LISTENERS => [['tls' => true]],
            ConfigProvider::TLS       => ['certificate' => 'c.pem', 'private_key' => 'k.pem'],
        ]);

        static::assertTrue($valid[ConfigProvider::LISTENERS][0]['tls']);
    }

    /**
     * @param array<string, mixed> $config
     */
    #[Test]
    #[DataProvider('invalidValues')]
    public function typeAndRangeViolationsAreRejected(array $config): void
    {
        $this->expectException(ConfigurationException::class);
        $this->expectExceptionMessage('Invalid "http-server" configuration');

        $this->validator->validate($config);
    }

    #[Test]
    public function unixListenerHasAPathAndNoHostOrPort(): void
    {
        $valid = $this->validator->validate([
            ConfigProvider::LISTENERS => [['protocol' => 'unix', 'path' => '/tmp/a.sock']],
        ]);

        static::assertSame(
            ['host' => null, 'port' => null, 'path' => '/tmp/a.sock', 'protocol' => 'unix', 'tls' => false],
            $valid[ConfigProvider::LISTENERS][0],
        );
    }

    #[Test]
    public function unixListenerNeedsAPath(): void
    {
        $this->expectException(ConfigurationException::class);
        $this->expectExceptionMessage('needs a path');

        $this->validator->validate([ConfigProvider::LISTENERS => [['protocol' => 'unix']]]);
    }

    #[Test]
    public function unknownProtocolIsRejected(): void
    {
        $this->expectException(ConfigurationException::class);
        $this->expectExceptionMessage('at path "listeners.0.protocol"');

        $this->validator->validate([ConfigProvider::LISTENERS => [['protocol' => 'spdy']]]);
    }

    #[Test]
    public function userValuesOverrideTheDefaults(): void
    {
        $valid = $this->validator->validate([
            ConfigProvider::WORKERS    => 4,
            ConfigProvider::LISTENERS  => [['port' => 9000]],
            ConfigProvider::HOT_RELOAD => ['enabled' => true, 'paths' => ['src']],
        ]);

        static::assertSame(4, $valid[ConfigProvider::WORKERS]);
        static::assertSame(9000, $valid[ConfigProvider::LISTENERS][0]['port']);
        static::assertSame('0.0.0.0', $valid[ConfigProvider::LISTENERS][0]['host']);
        static::assertSame(300, $valid[ConfigProvider::HOT_RELOAD]['debounce_ms']);
    }

    #[Test]
    public function validLogSettingsPass(): void
    {
        $valid = $this->validator->validate([
            ConfigProvider::LOG => [
                'severity' => 'info',
                'sinks'    => [
                    [
                        'type'     => 'file',
                        'path'     => 'a.log',
                        'format'   => 'json',
                        'category' => 'access',
                        'level'    => 'debug',
                    ],
                    ['type' => 'stdout'],
                ],
            ],
        ]);

        static::assertSame('info', $valid[ConfigProvider::LOG]['severity']);
        static::assertCount(2, $valid[ConfigProvider::LOG]['sinks']);
    }

    #[Test]
    public function validStaticMountsPass(): void
    {
        $valid = $this->validator->validate([
            ConfigProvider::STATIC_MOUNTS => [
                [
                    'prefix'     => '/assets/',
                    'root'       => 'public/assets',
                    'dotfiles'   => 'ignore',
                    'on_missing' => 'not_found',
                ],
                [
                    'prefix'     => '/files/',
                    'root'       => '/srv/files',
                    'index'      => [],
                    'mime_types' => ['webp' => 'image/webp'],
                ],
            ],
        ]);

        static::assertCount(2, $valid[ConfigProvider::STATIC_MOUNTS]);
    }

    protected function setUp(): void
    {
        $this->validator = new AggregatedValidator();
    }
}
