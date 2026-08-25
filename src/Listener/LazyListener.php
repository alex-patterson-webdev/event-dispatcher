<?php

declare(strict_types=1);

namespace Arp\EventDispatcher\Listener;

use Arp\EventDispatcher\Listener\Exception\EventListenerException;

class LazyListener
{
    private readonly object $factory;

    private string $factoryMethodName = '__invoke';

    private string $listenerMethodName = '__invoke';

    private bool $useFactoryMethod = false;

    public function __construct(
        callable|object $factory,
        ?string $factoryMethodName = null,
        ?string $listenerMethodName = null,
    ) {
        if (is_object($factory) && null !== $factoryMethodName) {
            $this->factory = $factory;
            $this->useFactoryMethod = true;
        } elseif (is_callable($factory)) {
            $this->factory = $factory(...);
        } elseif (is_object($factory)) {
            $this->factory = $factory;
        }

        $this->factoryMethodName = $factoryMethodName ?? $this->factoryMethodName;
        $this->listenerMethodName = $listenerMethodName ?? $this->listenerMethodName;
    }

    /**
     * @throws EventListenerException
     */
    public function __invoke(object $event): mixed
    {
        $factory = (!$this->useFactoryMethod && is_callable($this->factory))
            ? $this->factory
            : [$this->factory, $this->factoryMethodName];

        if (is_callable($factory)) {
            $listener = $factory();
        } else {
            throw new EventListenerException(
                sprintf(
                    'The method \'%s\' is not callable for lazy load factory \'%s\'',
                    $this->factoryMethodName,
                    $this->getCallableTargetType($factory),
                ),
            );
        }

        $listener = is_callable($listener) ? $listener : [$listener, $this->listenerMethodName];
        if (!is_callable($listener)) {
            throw new EventListenerException(
                sprintf(
                    'The method \'%s\' is not callable for lazy load event listener \'%s\'',
                    $this->listenerMethodName,
                    $this->getCallableTargetType($listener),
                ),
            );
        }

        return $listener($event);
    }

    private function getCallableTargetType(mixed $target): string
    {
        if (is_array($target) && isset($target[0]) && is_object($target[0])) {
            return get_debug_type($target[0]);
        }

        return get_debug_type($target);
    }
}
