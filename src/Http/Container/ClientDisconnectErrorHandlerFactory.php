<?php

declare(strict_types=1);

namespace Webware\Async\Http\Container;

use Laminas\Stratigility\Middleware\ErrorHandler;
use Mezzio\Middleware\ErrorResponseGenerator;
use Psl\Type;
use Psl\Type\Exception\Exception as TypeException;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;
use Psr\Container\NotFoundExceptionInterface;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Server\MiddlewareInterface;
use Webware\Async\Http\ClientDisconnectErrorHandler;

/**
 * Builds the error handler service the way Mezzio does, then puts client disconnects out of the application's reach.
 */
final readonly class ClientDisconnectErrorHandlerFactory
{
    /**
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     * @throws TypeException
     */
    public function __invoke(ContainerInterface $container): MiddlewareInterface
    {
        $generator = $container->has(ErrorResponseGenerator::class)
            ? Type\instance_of(ErrorResponseGenerator::class)->assert($container->get(ErrorResponseGenerator::class))
            : null;

        return new ClientDisconnectErrorHandler(new ErrorHandler(
            responseFactory  : Type\instance_of(ResponseFactoryInterface::class)
                ->assert(
                    $container->get(ResponseFactoryInterface::class),
                ),
            responseGenerator: $generator,
        ));
    }
}
