<?php

declare(strict_types=1);

namespace WebwareTest\Async;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Webware\Async\PathResolver;

#[CoversClass(PathResolver::class)]
final class PathResolverTest extends TestCase
{
    /**
     * @return iterable<string, array{string, string}>
     */
    public static function paths(): iterable
    {
        yield 'empty' => ['', ''];
        yield 'relative' => ['config/container.php', '/srv/app/config/container.php'];
        yield 'unix absolute' => ['/etc/app.php', '/etc/app.php'];
        yield 'windows absolute' => ['C:\\app\\a.php', 'C:\\app\\a.php'];
        yield 'a drive letter that is not at the start is relative' => ['a/C:/b', '/srv/app/a/C:/b'];
        yield 'windows forward slash' => ['D:/app/a.php', 'D:/app/a.php'];
    }

    #[Test]
    #[DataProvider('paths')]
    public function resolvesAgainstTheRoot(string $path, string $expected): void
    {
        static::assertSame($expected, new PathResolver('/srv/app/')->absolute($path));
    }
}
