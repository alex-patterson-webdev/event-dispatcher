---
title: Stopping an event
nav_order: 5
---

# Stopping an event

Some events need only one answer. An event that implements PSR-14's `StoppableEventInterface` can prevent the remaining
listeners from running.

## Create an event that can stop

The dispatcher calls `isPropagationStopped()` before it looks for listeners, and again after each listener has run. Your
event decides when to return `true`. This one stops as soon as it has a price:

```php
use Psr\EventDispatcher\StoppableEventInterface;

final class PriceRequested implements StoppableEventInterface
{
    public ?int $price = null;

    public function isPropagationStopped(): bool
    {
        return null !== $this->price;
    }
}
```

The first listener that knows the price sets it, and the later ones do not run:

```php
use Arp\EventDispatcher\EventDispatcher;
use Arp\EventDispatcher\Listener\ListenerProvider;

$log = [];
$dispatcher = new EventDispatcher(new ListenerProvider());

$dispatcher->addListenersForEvent(PriceRequested::class, [
    static function (PriceRequested $event) use (&$log): void {
        $log[] = 'no special offer';
    },
    static function (PriceRequested $event) use (&$log): void {
        $log[] = 'price list';
        $event->price = 1999;
    },
    static function (PriceRequested $event) use (&$log): void {
        $log[] = 'ask supplier';
    },
]);

$event = $dispatcher->dispatch(new PriceRequested());

assert(1999 === $event->price);
assert(['no special offer', 'price list'] === $log);
```

Use [priorities](listener-order.md) to choose which listener is asked first.

## Dispatch an event that has already stopped

No listeners run:

```php
$log = [];

$dispatcher->dispatch($event);

assert([] === $log);
```

## Events that cannot stop

Events that do not implement the interface always reach every matching listener, unless one of them
[throws an exception](error-handling.md#a-listener-fails).

Stopping an event also stops the listeners for its parent classes and interfaces, because they all share one order.
