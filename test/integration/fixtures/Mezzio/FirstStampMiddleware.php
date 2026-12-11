<?php

declare(strict_types=1);

namespace WebwareTestIntegration\Async\Fixtures\Mezzio;

/**
 * The first stamp of the chain, so a test can prove it runs before the second one.
 */
final readonly class FirstStampMiddleware extends StampMiddleware
{
    public function __construct()
    {
        parent::__construct(
            stamp: 'first',
        );
    }
}
