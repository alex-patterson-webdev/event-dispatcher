---
title: Error handling
nav_order: 9
---

# Error handling

| Situation | Exception | When |
| --- | --- | --- |
| A listener fails | The listener's own exception | When the event is dispatched |
| A lazy listener's factory or listener cannot be called | `EventListenerException` | When the event is dispatched |
| A list contains something that is not a listener | `EventListenerException` | When it is registered |
| An event cannot be named | `EventListenerException` | When a listener is added or the event is dispatched |
| A parameter name in array access or `removeParams()` is not valid | `\InvalidArgumentException` | When the name is used |

`EventListenerException` is in the `Arp\EventDispatcher\Listener\Exception` namespace.

PHP itself throws a `\TypeError` when an argument has the wrong type and PHP does not convert it.

## A listener fails

The exception is passed on unchanged, and the remaining listeners do not run:

```php
use Arp\EventDispatcher\EventDispatcher;
use Arp\EventDispatcher\Listener\ListenerProvider;

final class OrderShipped
{
}

$log = [];
$dispatcher = new EventDispatcher(new ListenerProvider());

$dispatcher->addListenersForEvent(OrderShipped::class, [
    static function (): never {
        throw new \RuntimeException('Mail server is not available');
    },
    static function () use (&$log): void {
        $log[] = 'update stock';
    },
]);

try {
    $dispatcher->dispatch(new OrderShipped());
    assert(false);
} catch (\RuntimeException $e) {
    assert('Mail server is not available' === $e->getMessage());
    assert([] === $log);
}
```

### Continue after a failure

PSR-14 requires the dispatcher to stop here. If a listener is not essential, catch its exceptions inside the listener.
This function does that for any listener:

```php
$optional = static function (callable $listener) use (&$log): \Closure {
    return static function (object $event) use ($listener, &$log): void {
        try {
            $listener($event);
        } catch (\Exception $e) {
            $log[] = $e->getMessage();
        }
    };
};

$dispatcher = new EventDispatcher(new ListenerProvider());

$dispatcher->addListenersForEvent(OrderShipped::class, [
    $optional(static function (): never {
        throw new \RuntimeException('Mail server is not available');
    }),
    static function () use (&$log): void {
        $log[] = 'update stock';
    },
]);

$dispatcher->dispatch(new OrderShipped());

assert(['Mail server is not available', 'update stock'] === $log);
```

## A lazy listener cannot be created

A [lazy listener](lazy-listeners.md) fails when its factory or listener cannot be called:

```php
use Arp\EventDispatcher\Listener\Exception\EventListenerException;
use Arp\EventDispatcher\Listener\LazyListener;

$listener = new LazyListener(static fn (): \stdClass => new \stdClass(), null, 'handle');

try {
    $listener(new OrderShipped());
    assert(false);
} catch (EventListenerException $e) {
    assert("The method 'handle' is not callable for lazy load event listener 'stdClass'" === $e->getMessage());
}
```

An exception thrown by the factory itself is passed on unchanged.

One mistake is found earlier. A factory must be callable or an object, so PHP rejects anything else, such as the name of
a function that does not exist, when you create the `LazyListener`:

```php
try {
    new LazyListener('missing_function');
    assert(false);
} catch (\TypeError $e) {
    assert(str_contains($e->getMessage(), '($factory) must be of type'));
}
```

## A list contains something that is not a listener

```php
$provider = new ListenerProvider();

try {
    $provider->addListenersForEvent(OrderShipped::class, [static fn (): null => null, 'not a function']);
    assert(false);
} catch (EventListenerException $e) {
    assert('Event listeners must be callable; string provided' === $e->getMessage());
}
```

The listeners before it stay registered:

```php
assert(1 === count($provider->getListenersForEvent(new OrderShipped())));
```

`addListenerForEvent()` declares its listener as `callable`, so PHP throws a `\TypeError` for anything else.

## An event cannot be named

This happens when an `EventNameResolverException` is thrown by a
[custom name resolver](listener-providers.md#change-how-events-are-named) or by the event's own
[`getEventName()`](events.md#name-your-own-events) method. The original exception is available from `getPrevious()`:

```php
use Arp\EventDispatcher\Resolver\EventNameResolverInterface;
use Arp\EventDispatcher\Resolver\Exception\EventNameResolverException;

$provider = new ListenerProvider(new class () implements EventNameResolverInterface {
    public function resolveEventName(string|object $event): string
    {
        throw new EventNameResolverException('No name for this event');
    }
});

try {
    $provider->getListenersForEvent(new OrderShipped());
    assert(false);
} catch (EventListenerException $e) {
    assert('Failed to resolve the event name : No name for this event' === $e->getMessage());
    assert($e->getPrevious() instanceof EventNameResolverException);
}
```

Any other exception is passed on unchanged.

## A parameter name is not valid

Array access and `removeParams()` accept [strings and integers](event-parameters.md#parameter-names). They throw an
`\InvalidArgumentException` for anything else:

```php
use Arp\EventDispatcher\Event\Parameters;

$parameters = new Parameters();

try {
    $parameters[] = 'no name';
    assert(false);
} catch (\InvalidArgumentException $e) {
    assert('Parameter keys must be strings; null key provided' === $e->getMessage());
}
```

Methods that take one name, such as `getParam()` and `setParam()`, declare it as a `string`, so PHP checks it:

- If your file uses `strict_types`, PHP throws a `\TypeError` for anything except a string.
- If it does not, PHP converts integers, floats, booleans and objects that have a `__toString()` method to strings. It
  throws a `\TypeError` for anything else, such as `null` or an array.
