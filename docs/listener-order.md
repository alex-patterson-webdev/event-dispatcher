---
title: Listener order
nav_order: 4
---

# Listener order

Listeners run one after another. The highest priority runs first, and listeners with the same priority run in the order
they were added.

## Set a priority

The priority is the third argument. It can be any integer, and is `1` if you leave it out:

```php
use Arp\EventDispatcher\EventDispatcher;
use Arp\EventDispatcher\Listener\ListenerProvider;

final class PageRequested
{
}

$log = [];
$record = static function (string $name) use (&$log): \Closure {
    return static function () use ($name, &$log): void {
        $log[] = $name;
    };
};

$dispatcher = new EventDispatcher(new ListenerProvider());
$dispatcher->addListenerForEvent(PageRequested::class, $record('write to log'), -100);
$dispatcher->addListenerForEvent(PageRequested::class, $record('load page'));
$dispatcher->addListenerForEvent(PageRequested::class, $record('add menu'));
$dispatcher->addListenerForEvent(PageRequested::class, $record('check access'), 100);

$dispatcher->dispatch(new PageRequested());

assert(['check access', 'load page', 'add menu', 'write to log'] === $log);
```

## Add several listeners

`addListenersForEvent()` gives every listener in the list the same priority, so they keep their order:

```php
final class CacheCleared
{
}

$dispatcher->addListenersForEvent(CacheCleared::class, [$record('first'), $record('second')], 10);

$log = [];
$dispatcher->dispatch(new CacheCleared());

assert(['first', 'second'] === $log);
```

Any iterable works, including a generator.

## Order across types

When listeners [match by type](events.md#match-by-type), the same rule applies to all of them together. A listener for a
parent class does not run before or after a listener for the child class because of its type:

```php
class MessageSent
{
}

final class EmailSent extends MessageSent
{
}

$dispatcher->addListenerForEvent(EmailSent::class, $record('email'), 5);
$dispatcher->addListenerForEvent(MessageSent::class, $record('message, early'), 10);
$dispatcher->addListenerForEvent(MessageSent::class, $record('message, late'), 5);

$log = [];
$dispatcher->dispatch(new EmailSent());

assert(['message, early', 'email', 'message, late'] === $log);
```

## Add a listener while an event is dispatched

A listener can register another one. The new listener starts with the next event, not the current one:

```php
final class Tick
{
}

$dispatcher->addListenerForEvent(Tick::class, static function () use ($dispatcher, $record, &$log): void {
    $log[] = 'original';
    $dispatcher->addListenerForEvent(Tick::class, $record('added'));
});

$log = [];
$dispatcher->dispatch(new Tick());
assert(['original'] === $log);

$log = [];
$dispatcher->dispatch(new Tick());
assert(['original', 'added'] === $log);
```
