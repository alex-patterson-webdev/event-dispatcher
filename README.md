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
- Iteration clones the queue before dispatch.

Because dispatch iterates over a cloned queue, listeners added during a dispatch do not affect the active dispatch. They
can affect later dispatches through the same provider.

### Extension Contracts

`AggregateListenerInterface` is public extension API for listener aggregates that register their listeners through an
`AddListenerAwareInterface` boundary. `NamedEvent::$eventName` and `ListenerProvider::$eventNameResolver` remain
protected mutable extension points for compatible subclasses.

`PriorityQueue` is deliberately final: its comparison implementation protects higher-priority-first ordering and
same-priority insertion order.

## Event Names

`Arp\EventDispatcher\Resolver\EventNameResolver` resolves event names as follows:

- string input is returned unchanged
- `EventNameAwareInterface` input returns `getEventName()`
- other objects resolve to `get_class($event)`

The provider uses exact event-name matching. Registering a listener for a parent class or interface does not match child
event objects unless a custom resolver returns that exact name.

`Arp\EventDispatcher\Event\NamedEvent` is a convenience event for string event names:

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

If an event is already stopped before dispatch, no listeners are called. If a listener stops propagation during dispatch,
later listeners are skipped.

## Lazy Listeners

`Arp\EventDispatcher\Listener\LazyListener` creates a listener at dispatch time through a factory.

```php
use Arp\EventDispatcher\Listener\LazyListener;

$listener = new LazyListener($factory, 'createListener', 'handle');
```

If an explicit factory method is supplied, it is used before treating an invokable factory object as a generic callable.
The resolved listener may be callable itself or expose the configured listener method. Invalid factories or listeners
throw `Arp\EventDispatcher\Listener\Exception\EventListenerException`.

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

Parameter keys must be strings. Numeric or non-string keys throw `InvalidArgumentException` with a clear message.

`Arp\EventDispatcher\Event\ImmutableParameters` wraps a `ParametersInterface` and preserves the existing no-op mutation
behavior for setter and remover methods.

## Local Development

Use the Docker-backed PHP 8.4 wrappers for repeatable local validation:

```bash
bin/php -v
bin/composer install
bin/composer validate --strict
bin/composer standards-check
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

Coverage is optional and separate from the default local test command:

```bash
bin/composer test-coverage
```

Development tooling is declared in `composer.json`, installed locally with Composer, and governed by
`alex-patterson-webdev/development-standards`. The committed `composer.lock` makes development and CI validation
reproducible; it does not constrain dependency resolution when this library is installed by a consumer.

Review and apply standards projection updates explicitly:

```bash
bin/composer standards-preview
bin/composer standards-update
bin/composer standards-check
```
