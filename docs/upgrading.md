---
title: Upgrading
nav_order: 11
---

# Upgrading

## From 3.0 to 5.x

Version `4.0` was not published, so its changes are included here. The
[changelog](https://github.com/alex-patterson-webdev/event-dispatcher/blob/master/CHANGELOG.md) lists every change.
These are the ones most likely to need work.

### Update PHP

Version `5.0` needs PHP 8.4 or newer. Version `3.0` needed PHP 8.1.

### Check events that extend other events

This is the most important change. Listeners for a parent class or an interface now receive child events. In `3.0`, only
the exact class or name matched:

```php
use Arp\EventDispatcher\EventDispatcher;
use Arp\EventDispatcher\Listener\ListenerProvider;

class LoginAttempted
{
}

final class LoginSucceeded extends LoginAttempted
{
}

$log = [];
$dispatcher = new EventDispatcher(new ListenerProvider());

$dispatcher->addListenerForEvent(LoginAttempted::class, static function () use (&$log): void {
    $log[] = 'attempted';
});
$dispatcher->addListenerForEvent(LoginSucceeded::class, static function () use (&$log): void {
    $log[] = 'succeeded';
});

$dispatcher->dispatch(new LoginSucceeded());

assert(['attempted', 'succeeded'] === $log); // Version 3.0 called only the second listener
```

Look for listeners that are registered for a class or interface that other events extend or implement. If such a
listener [stops the event](stopping-events.md), later listeners for the child class do not run.

There are three ways to keep the old result:

- Give the events a shared parent that has no listeners, instead of extending each other.
- Return early from the listener when the event is a child class.
- Use a provider that [matches only the event name](listener-providers.md#match-only-the-event-name).

### Check listeners for NamedEvent

A listener registered for `NamedEvent::class` now receives every `NamedEvent`, whatever its name. In `3.0`, it was not
called, because only the event's name matched.

Your own events that implement `EventNameAwareInterface` change in the same way. They now also reach the listeners for
their own class, parent classes and interfaces. They reach listeners for `NamedEvent::class` only if they extend it.

### Update classes that extend ListenerProvider

- The `$collections` property is removed. Use `getListenersForEvent()` to read listeners.
- `getListenersForEvent()` returns a new collection each time. Adding a listener to it no longer adds it to the
  provider, so use `addListenerForEvent()`.
- `createListenerCollection()` is now called each time an event needs its listeners. In `3.0`, it was called once for
  each event name, and listeners went into that collection when you registered them.

If you override `createListenerCollection()`, check your collection class:

- Return a new collection each time. If you return the same one again, its listeners are called more than once.
- `addListener()` is called when an event is dispatched. If it rejects a listener, that no longer happens when the
  listener is registered.
- The provider no longer calls `addListeners()`, so put your own code in `addListener()`.
- Anything that the collection remembers is lost after each event.

### Check lazy listeners with method names

`LazyListener` now calls the methods that you name on a factory object or a listener. In `3.0`, they were ignored if the
object could also be called directly, which includes every closure. Remove any method name that you do not want to be
used. If the method does not exist, dispatching the event now throws an `EventListenerException`.

### Check event parameters

- An event created with a generator, or another iterable such as `ArrayIterator`, now keeps its parameters. In `3.0`,
  only arrays and objects that implement `ParametersInterface` worked, and other parameters were lost.
- Numeric names such as `'1'` now work everywhere. In `3.0`, `setParam('1', $value)` worked, but arrays with numeric
  keys, such as `['a', 'b']`, and array access such as `$parameters[1]` caused a `\TypeError`.
- `getKeys()` now returns only strings. In `3.0`, it returned the name `'1'` as the integer `1`.

### Update error handling

These problems caused a `\TypeError` in `3.0`:

| Problem | Exception in 5.x |
| --- | --- |
| `addListenersForEvent()` receives something that cannot be called | `EventListenerException` |
| A parameter name in array access or `removeParams()` is not a string or an integer | `\InvalidArgumentException` |

Methods that take one parameter name, such as `getParam()`, have not changed. PHP still throws a `\TypeError` for a name
that it [does not accept as a string](error-handling.md#a-parameter-name-is-not-valid).
