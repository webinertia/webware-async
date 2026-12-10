<?php

declare(strict_types=1);

namespace WebwareTestIntegration\Async\Fixtures\Mezzio;

use Laminas\Stratigility\Middleware\ErrorHandler;
use Mezzio\Middleware\ErrorResponseGenerator;
use Psl\Type;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseFactoryInterface;

/**
 * Builds the plain Stratigility error handler, so a test can show what happens without the package replacement.
 */
final readonly class PlainErrorHandlerFactory
{
    public function __invoke(ContainerInterface $container): ErrorHandler
    {
        return new ErrorHandler(
            responseFactory  : Type\instance_of(ResponseFactoryInterface::class)
                ->assert(
                    $container->get(ResponseFactoryInterface::class),
                ),
            responseGenerator: $container->has(ErrorResponseGenerator::class)
                ? Type\instance_of(ErrorResponseGenerator::class)
                    ->assert($container->get(ErrorResponseGenerator::class))
                : null,
        );
    }
}
