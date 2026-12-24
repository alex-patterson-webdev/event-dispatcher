<?php

declare(strict_types=1);

namespace Arp\EventDispatcher\Listener;

use Arp\EventDispatcher\Listener\Exception\EventListenerException;
use Arp\EventDispatcher\Resolver\EventNameResolver;
use Arp\EventDispatcher\Resolver\EventNameResolverInterface;
use Arp\EventDispatcher\Resolver\Exception\EventNameResolverException;

class ListenerProvider implements AddableListenerProviderInterface
{
    protected EventNameResolverInterface $eventNameResolver;

    /**
     * @var array<array-key, array<int, array{callable, int}>> Listeners and priorities, by event name and order added
     */
    private array $listeners = [];

    private int $listenerCount = 0;

    public function __construct(?EventNameResolverInterface $eventNameResolver = null)
    {
        $this->eventNameResolver = $eventNameResolver ?? new EventNameResolver();
    }

    /**
     * Returns a new collection each time. Adding a listener to it does not add the listener to the provider.
     *
     * @return iterable<callable>&ListenerCollectionInterface
     *
     * @throws EventListenerException
     */
    public function getListenersForEvent(object $event): iterable
    {
        try {
            $eventNames = $this->resolveEventNames($event);
        } catch (EventNameResolverException $e) {
            throw $this->createResolverException($e);
        }

        $matches = [];
        foreach ($eventNames as $eventName) {
            $matches += $this->listeners[$eventName] ?? [];
        }

        ksort($matches);

        $collection = $this->createListenerCollection();
        foreach ($matches as [$listener, $priority]) {
            $collection->addListener($listener, $priority);
        }

        return $collection;
    }

    /**
     * @throws EventListenerException
     */
    public function addListenerForEvent(object|string $event, callable $listener, int $priority = 1): void
    {
        $this->listeners[$this->resolveEventName($event)][$this->listenerCount++] = [$listener, $priority];
    }

    /**
     * @param iterable<mixed> $listeners
     *
     * @throws EventListenerException  If the $event name cannot be resolved.
     */
    public function addListenersForEvent(object|string $event, iterable $listeners, int $priority = 1): void
    {
        $eventName = $this->resolveEventName($event);

        foreach ($listeners as $listener) {
            if (!is_callable($listener)) {
                throw new EventListenerException(
                    sprintf(
                        'Event listeners must be callable; %s provided',
                        get_debug_type($listener),
                    ),
                );
            }

            $this->listeners[$eventName][$this->listenerCount++] = [$listener, $priority];
        }
    }

    /**
     * Creates the collection that is returned for one event.
     *
     * @param array<callable> $listeners
     */
    protected function createListenerCollection(array $listeners = []): ListenerCollectionInterface
    {
        return new ListenerCollection($listeners);
    }

    /**
     * Returns every name that a listener can be registered for to receive the event: the event name, then the event's
     * class, parent classes and interfaces. Override this method to change which listeners match.
     *
     * @return list<string>
     *
     * @throws EventNameResolverException
     */
    protected function resolveEventNames(object $event): array
    {
        return [
            $this->eventNameResolver->resolveEventName($event),
            $event::class,
            ...array_values(class_parents($event)),
            ...array_values(class_implements($event)),
        ];
    }

    /**
     * @throws EventListenerException
     */
    private function resolveEventName(string|object $event): string
    {
        try {
            return $this->eventNameResolver->resolveEventName($event);
        } catch (EventNameResolverException $e) {
            throw $this->createResolverException($e);
        }
    }

    private function createResolverException(EventNameResolverException $e): EventListenerException
    {
        return new EventListenerException(
            sprintf(
                'Failed to resolve the event name : %s',
                $e->getMessage(),
            ),
            $e->getCode(),
            $e,
        );
    }
}
