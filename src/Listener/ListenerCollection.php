<?php

declare(strict_types=1);

namespace Arp\EventDispatcher\Listener;

use Arp\EventDispatcher\Listener\Exception\EventListenerException;

class ListenerCollection implements ListenerCollectionInterface
{
    private readonly PriorityQueue $listeners;

    private int $queueOrder = PHP_INT_MAX;

    /**
     * @param iterable<mixed> $listeners
     *
     * @throws EventListenerException
     */
    public function __construct(iterable $listeners = [])
    {
        $this->listeners = new PriorityQueue();

        if (!empty($listeners)) {
            $this->addListeners($listeners);
        }
    }

    /**
     * @param iterable<mixed> $listeners
     *
     * @throws EventListenerException
     */
    public function addListeners(iterable $listeners, int $priority = 1): void
    {
        foreach ($listeners as $listener) {
            if (!is_callable($listener)) {
                throw new EventListenerException(
                    sprintf(
                        'Event listeners must be callable; %s provided',
                        get_debug_type($listener),
                    ),
                );
            }

            $this->addListener($listener, $priority);
        }
    }

    public function addListener(callable $listener, int $priority = 1): void
    {
        $this->listeners->insert($listener, [$priority, $this->queueOrder--]);
    }

    /**
     * @return \Traversable<int, callable>
     */
    public function getIterator(): \Traversable
    {
        $iterator = clone $this->listeners;
        $iterator->rewind();

        return $iterator;
    }

    public function count(): int
    {
        return $this->listeners->count();
    }
}
