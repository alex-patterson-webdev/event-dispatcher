# alex-patterson-webdev/event-dispatcher

`alex-patterson-webdev/event-dispatcher` is a small PSR-14 event dispatcher component.

It provides event dispatchers, listener providers, listener collections, event-name resolution helpers, lazy listener
support, and simple string-keyed event parameter bags.

## Requirements

- PHP 8.4 or newer
- `psr/event-dispatcher`

## Installation

```bash
composer require alex-patterson-webdev/event-dispatcher
```

## Basic Usage

```php
use Arp\EventDispatcher\EventDispatcher;
use Arp\EventDispatcher\Listener\ListenerProvider;

$provider = new ListenerProvider();
$dispatcher = new EventDispatcher($provider);

$provider->addListenerForEvent(
    UserRegistered::class,
    static function (UserRegistered $event): void {
        // Handle the event.
    },
);

$event = new UserRegistered('alex@example.com');
$dispatcher->dispatch($event);
```

`EventDispatcher` implements `Psr\EventDispatcher\EventDispatcherInterface` and uses a listener provider to find the
listeners for each dispatched event.

## Dispatch Behavior

- `dispatch()` returns the same event object instance it receives.
- Listeners receive that same event object.
- Listener return values are ignored.
- Exceptions thrown by listeners propagate unchanged.
- Non-stoppable events call all matching listeners.
- `Psr\EventDispatcher\StoppableEventInterface` events stop later listeners when `isPropagationStopped()` returns
  `true`.

## Core Concepts

### EventDispatcher

`Arp\EventDispatcher\EventDispatcher` accepts an
`Arp\EventDispatcher\Listener\AddableListenerProviderInterface`, commonly
`Arp\EventDispatcher\Listener\ListenerProvider`.

It dispatches events and also exposes methods for adding listeners to the underlying provider.

### ImmutableEventDispatcher

`Arp\EventDispatcher\ImmutableEventDispatcher` accepts any PSR listener provider and exposes only the PSR dispatcher
API. This is useful when dispatching should be available without also exposing listener registration methods.

### ListenerProvider

`Arp\EventDispatcher\Listener\ListenerProvider` implements `Psr\EventDispatcher\ListenerProviderInterface` and
`Arp\EventDispatcher\Listener\AddableListenerProviderInterface`.

```php
use Arp\EventDispatcher\Listener\ListenerProvider;

$provider = new ListenerProvider();

$provider->addListenerForEvent(
    UserRegistered::class,
    static function (UserRegistered $event): void {
        // Handle the event.
    },
);

$provider->addListenersForEvent(UserRegistered::class, [
    static function (UserRegistered $event): void {
        // First listener.
    },
    static function (UserRegistered $event): void {
        // Second listener.
    },
]);
```

`addListenersForEvent()` accepts an iterable of callables. Invalid listener entries throw
`Arp\EventDispatcher\Listener\Exception\EventListenerException`.

### ListenerCollection And PriorityQueue

`Arp\EventDispatcher\Listener\ListenerCollection` stores listeners in a priority queue.

Ordering rules:

- Higher numeric priority runs before lower priority.
- Same-priority listeners run in insertion order.
- Iteration clones the queue.

The provider creates a new collection for each event, so listeners added during a dispatch do not affect the active
dispatch. They can affect later dispatches through the same provider. Adding a listener to a returned collection does
not add it to the provider.

### Extension Contracts

`AggregateListenerInterface` is public extension API for listener aggregates that register their listeners through an
`AddListenerAwareInterface` boundary. `NamedEvent::$eventName` and `ListenerProvider::$eventNameResolver` remain
protected mutable extension points for compatible subclasses. Subclasses of `ListenerProvider` can also override
`resolveEventNames()`, to change which listeners match an event, and `createListenerCollection()`.

`PriorityQueue` is deliberately final: its comparison implementation protects higher-priority-first ordering and
same-priority insertion order.

## Event Matching

As [PSR-14](https://www.php-fig.org/psr/psr-14/) requires, an event reaches the listeners registered for its class, its
parent classes and its interfaces. It also reaches the listeners registered for its event name.

- Priority, then insertion order, applies across all matching listeners, whichever type they were registered for.
- Each registration is one call. A listener registered for both a parent and a child is called twice for the child.
- A listener registered for a child class is not called for a parent event.

To match only the exact event name, override `resolveEventNames()`:

```php
use Arp\EventDispatcher\Listener\ListenerProvider;

final class ExactListenerProvider extends ListenerProvider
{
    protected function resolveEventNames(object $event): array
    {
        return [$this->eventNameResolver->resolveEventName($event)];
    }
}
```

## Event Names

`Arp\EventDispatcher\Resolver\EventNameResolver` resolves event names as follows:

- string input is returned unchanged
- `EventNameAwareInterface` input returns `getEventName()`
- other objects resolve to `get_class($event)`

`Arp\EventDispatcher\Event\NamedEvent` is a convenience event for string event names. It also reaches listeners
registered for `NamedEvent::class`:

```php
use Arp\EventDispatcher\Event\NamedEvent;

$provider->addListenerForEvent('user.registered', $listener);
$dispatcher->dispatch(new NamedEvent('user.registered'));
```

Custom event objects can implement `Arp\EventDispatcher\Resolver\EventNameAwareInterface` when they need to supply their
own event name.

## Stoppable Events

Events that implement `Psr\EventDispatcher\StoppableEventInterface` can stop propagation.

```php
use Psr\EventDispatcher\StoppableEventInterface;

final class UserRegistered implements StoppableEventInterface
{
    private bool $stopped = false;

    public function stop(): void
    {
        $this->stopped = true;
    }

    public function isPropagationStopped(): bool
    {
        return $this->stopped;
    }
}
```

If an event is already stopped before dispatch, no listeners are called. If a listener stops propagation during
dispatch, later listeners are skipped.

## Lazy Listeners

`Arp\EventDispatcher\Listener\LazyListener` creates a listener at dispatch time through a factory.

```php
use Arp\EventDispatcher\Listener\LazyListener;

$listener = new LazyListener($factory, 'createListener', 'handle');
```

If an explicit factory method is supplied, it is used before treating an invokable factory object as a generic callable.
If an explicit listener method is supplied, it is always called on the resolved listener, even when the listener is
invokable. Without one, the resolved listener must be callable itself. Invalid factories or listeners throw
`Arp\EventDispatcher\Listener\Exception\EventListenerException`.

## Event Parameters

`Arp\EventDispatcher\Event\Parameters` is a mutable string-keyed parameter bag. `AbstractEvent` accepts arrays,
traversables, or a `ParametersInterface` instance.

```php
use Arp\EventDispatcher\Event\AbstractEvent;

final class UserRegistered extends AbstractEvent
{
}

$event = new UserRegistered(new ArrayIterator([
    'email' => 'alex@example.com',
]));

$email = $event->getParam('email');
```

Parameter names are strings. Numeric names, such as `'1'`, are accepted, and `getKeys()` returns them as strings. PHP
turns numeric string array keys into integers, so an integer key is treated as the same name, and `getParams()` and
iteration return it as an integer. Other key types throw `InvalidArgumentException` with a clear message.

`Arp\EventDispatcher\Event\ImmutableParameters` wraps a `ParametersInterface` and preserves the existing no-op mutation
behavior for setter and remover methods.

## Local Development

Use the Docker-backed PHP 8.4 wrappers for repeatable local validation:

```bash
bin/php -v
bin/composer install
bin/composer test
bin/composer analyse
bin/composer cs-check
bin/qa
```

Default QA commands are non-mutating:

- `bin/composer test`
- `bin/composer analyse`
- `bin/composer cs-check`
- `bin/composer qa`

The explicit mutating formatter command is:

```bash
bin/composer cs-fix
```

`bin/qa` runs the tests, PHPStan, the coding standards checks and a security audit.

The committed `composer.lock` makes development and CI validation reproducible; it does not constrain dependency
resolution when this library is installed by a consumer.
