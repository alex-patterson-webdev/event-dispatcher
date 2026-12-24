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

A listener registered for `NamedEvent::class` now receives every named event. In `3.0`, it was never called unless an
event had that name. The same applies to your own events that implement `EventNameAwareInterface`.

### Update classes that extend ListenerProvider

- The `$collections` property is removed. Use `getListenersForEvent()` to read listeners.
- `createListenerCollection()` now creates the collection for each dispatched event, not one for each event name.
- `getListenersForEvent()` returns a new collection each time. Adding a listener to it no longer adds it to the
  provider, so use `addListenerForEvent()`.

### Check lazy listeners with method names

`LazyListener` now always calls the methods that you name. In `3.0`, they were ignored if the factory or listener could
be called directly. Remove any method name that you do not want to be used.

### Check event parameters

- An event created with an iterable that is not an array now keeps its parameters. In `3.0`, they were lost.
- Numeric names such as `'1'`, and lists such as `['a', 'b']`, are now accepted. In `3.0`, they caused a `\TypeError`.

### Update error handling

These problems caused a `\TypeError` in `3.0`:

| Problem | Exception in 5.x |
| --- | --- |
| `addListenersForEvent()` receives something that cannot be called | `EventListenerException` |
| A parameter name is not a string or an integer | `\InvalidArgumentException` |
