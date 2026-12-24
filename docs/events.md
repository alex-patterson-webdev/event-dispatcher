---
title: Events and matching
nav_order: 3
---

# Events and matching

Any object can be an event. Which listeners it reaches depends on its type and, if it has one, its name.

## Match by type

An event reaches the listeners registered for its class, its parent classes and its interfaces:

```php
use Arp\EventDispatcher\EventDispatcher;
use Arp\EventDispatcher\Listener\ListenerProvider;

interface UserEvent
{
}

class UserRegistered implements UserEvent
{
}

final class AdminRegistered extends UserRegistered
{
}

$log = [];
$dispatcher = new EventDispatcher(new ListenerProvider());

$dispatcher->addListenerForEvent(UserEvent::class, static function (UserEvent $event) use (&$log): void {
    $log[] = 'user event';
});
$dispatcher->addListenerForEvent(UserRegistered::class, static function (UserRegistered $event) use (&$log): void {
    $log[] = 'user registered';
});
$dispatcher->addListenerForEvent(AdminRegistered::class, static function (AdminRegistered $event) use (&$log): void {
    $log[] = 'admin registered';
});

$dispatcher->dispatch(new AdminRegistered());

assert(['user event', 'user registered', 'admin registered'] === $log);
```

It does not work the other way round. A parent event does not reach the listeners for a child class:

```php
$log = [];
$dispatcher->dispatch(new UserRegistered());

assert(['user event', 'user registered'] === $log);
```

Write class names with `::class`. Names are compared exactly, so a name with a leading backslash or different capital
letters does not match.

## Register a listener more than once

Each registration is one call. A listener registered for both a parent and a child class is called twice for the child:

```php
$calls = 0;
$count = static function () use (&$calls): void {
    $calls++;
};

$counting = new EventDispatcher(new ListenerProvider());
$counting->addListenerForEvent(UserRegistered::class, $count);
$counting->addListenerForEvent(AdminRegistered::class, $count);

$counting->dispatch(new AdminRegistered());

assert(2 === $calls);
```

## Match by name

Use `NamedEvent` when a class for every event would be too much. Register listeners for its name:

```php
use Arp\EventDispatcher\Event\NamedEvent;

$log = [];

$dispatcher->addListenerForEvent('report.created', static function (NamedEvent $event) use (&$log): void {
    $log[] = sprintf('report %d', $event->getParam('id'));
});

$dispatcher->dispatch(new NamedEvent('report.created', ['id' => 42]));

assert(['report 42'] === $log);
```

The second argument holds [parameters](event-parameters.md) for the listeners to read.

`NamedEvent` is a class, so a listener for `NamedEvent::class` receives every `NamedEvent`, whatever its name:

```php
$log = [];

$dispatcher->addListenerForEvent(NamedEvent::class, static function (NamedEvent $event) use (&$log): void {
    $log[] = $event->getEventName();
});

$dispatcher->dispatch(new NamedEvent('report.deleted'));

assert(['report.deleted'] === $log);
```

## Name your own events

Implement `EventNameAwareInterface` to give your own class a name. The name can depend on what the event contains:

```php
use Arp\EventDispatcher\Resolver\EventNameAwareInterface;

final readonly class FileUploaded implements EventNameAwareInterface
{
    public function __construct(public string $type)
    {
    }

    public function getEventName(): string
    {
        return sprintf('file.uploaded.%s', $this->type);
    }
}

$log = [];

$dispatcher->addListenerForEvent('file.uploaded.image', static function () use (&$log): void {
    $log[] = 'create thumbnail';
});
$dispatcher->addListenerForEvent(FileUploaded::class, static function () use (&$log): void {
    $log[] = 'scan for viruses';
});

$dispatcher->dispatch(new FileUploaded('image'));
assert(['create thumbnail', 'scan for viruses'] === $log);

$log = [];
$dispatcher->dispatch(new FileUploaded('text'));
assert(['scan for viruses'] === $log);
```

This class does not extend `NamedEvent`, so listeners for `NamedEvent::class` do not receive it.

To change how every event is named or matched, see [Listener providers](listener-providers.md#change-what-matches).
