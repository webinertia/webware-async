<?php

declare(strict_types=1);

namespace WebwareTest\Async\Server;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Webware\Async\Exception\ExtensionNotLoadedException;
use Webware\Async\Server\ExtensionGuard;

#[CoversClass(ExtensionGuard::class)]
final class ExtensionGuardTest extends TestCase
{
    #[Test]
    public function namesEveryMissingExtension(): void
    {
        $this->expectException(ExtensionNotLoadedException::class);
        $this->expectExceptionMessage('true_async, true_async_server');

        new ExtensionGuard(static fn(string $extension): bool => false)->assertLoaded();
    }

    #[Test]
    public function namesOnlyTheMissingExtension(): void
    {
        $guard = new ExtensionGuard(static fn(string $extension): bool => 'true_async' === $extension);

        try {
            $guard->assertLoaded();
            static::fail('An exception was expected.');
        } catch (ExtensionNotLoadedException $exception) {
            static::assertStringContainsString('true_async_server', $exception->getMessage());
            static::assertStringNotContainsString('true_async,', $exception->getMessage());
        }
    }

    #[Test]
    public function passesWhenBothExtensionsAreLoaded(): void
    {
        $this->expectNotToPerformAssertions();

        new ExtensionGuard(static fn(string $extension): bool => true)->assertLoaded();
    }
}
