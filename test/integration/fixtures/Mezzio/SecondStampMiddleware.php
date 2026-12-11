<?php

declare(strict_types=1);

namespace WebwareTestIntegration\Async\Fixtures\Mezzio;

/**
 * The second stamp of the chain.
 */
final readonly class SecondStampMiddleware extends StampMiddleware
{
    public function __construct()
    {
        parent::__construct(
            stamp: 'second',
        );
    }
}
