---
title: Home
nav_order: 1
---

# ARP Event Dispatcher

ARP Event Dispatcher is a lightweight [PSR-14](https://www.php-fig.org/psr/psr-14/) event dispatcher for PHP 8.4 and
newer. One part of your application announces that something happened, and other parts respond, without either knowing
about the other.

```php
use Arp\EventDispatcher\EventDispatcher;
use Arp\EventDispatcher\Listener\ListenerProvider;

final class OrderPlaced
{
    public string $status = 'new';
}

$dispatcher = new EventDispatcher(new ListenerProvider());

$dispatcher->addListenerForEvent(OrderPlaced::class, static function (OrderPlaced $event): void {
    $event->status = 'confirmed';
});

$event = $dispatcher->dispatch(new OrderPlaced());

assert('confirmed' === $event->status);
```

## Small and predictable

- **Use your own events.** Any object can be an event. There is no base class to extend.
- **Know what runs.** An event reaches the listeners for its class, its parent classes and its interfaces.
- **Know when it runs.** Listeners run at once, one after another. [Priorities](listener-order.md) set the order.
- **Create listeners when they are needed.** A [lazy listener](lazy-listeners.md) is not created until its event is
  dispatched.
- **Work with other packages.** Anything that accepts a PSR-14 dispatcher accepts this one, and the dispatcher can use
  any PSR-14 [listener provider](listener-providers.md).
- **Lightweight.** There is one dependency, `psr/event-dispatcher`, and nothing to configure.

## Guide

- [Getting started](getting-started.md): install the package and dispatch your first event.
- [Events and matching](events.md): choose which listeners an event reaches.
- [Listener order](listener-order.md): run listeners in the order you want.
- [Stopping an event](stopping-events.md): prevent later listeners from running.
- [Listener providers](listener-providers.md): organise listeners and change how they are found.
- [Lazy listeners](lazy-listeners.md): create a listener only when it is needed.
- [Event parameters](event-parameters.md): carry named values with an event.
- [Error handling](error-handling.md): understand failures and find their cause.
- [API reference](api-reference.md): look up a class, constructor or method.
- [Upgrading](upgrading.md): move from `3.0` to `5.x`.

Read the examples on each page as one PHP file, from top to bottom. They use `assert()` to show what is true at that
point, and the test suite runs them all.
