<?php

declare(strict_types=1);

namespace Webware\Async;

use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;
use Psr\Container\NotFoundExceptionInterface;
use Psr\EventDispatcher\EventDispatcherInterface;

/**
 * Dispatches lifecycle events when the application registered a PSR-14 dispatcher, and does nothing otherwise.
 *
 * A worker resolves its own dispatcher, so under a pool each thread dispatches through the dispatcher of its own
 * container.
 */
final readonly class EventDispatch
{
    public function __construct(
        private ?EventDispatcherInterface $dispatcher = null,
    ) {}

    public static function fromContainer(?ContainerInterface $container): self
    {
        if (null === $container || ! $container->has(EventDispatcherInterface::class)) {
            return new self();
        }

        try {
            /** @var mixed $service */
            $service = $container->get(EventDispatcherInterface::class);
        } catch (ContainerExceptionInterface|NotFoundExceptionInterface) {
            return new self();
        }

        if (! $service instanceof EventDispatcherInterface) {
            return new self();
        }

        return new self($service);
    }

    public function dispatch(object $event): void
    {
        $this->dispatcher?->dispatch($event);
    }
}
