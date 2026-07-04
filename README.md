# Arp\EventDispatcher

PSR-14-oriented event dispatching components with listener-provider, event-name, and string-keyed parameter helpers.

This package is a pure PHP component library. It is not an ARP application module and it does not provide application
bootstrap, module registration, container factories, or configuration loading.

## Requirements

- PHP 8.4 or newer
- `psr/event-dispatcher`

## Installation

```bash
composer require alex-patterson-webdev/event-dispatcher
```

## Component-Library Boundary

This repository deliberately does not contain:

- `src/Module.php`
- `config/module.config.php`
- application-level config loading
- ARP or Laminas container factories
- application bootstrap integration
- database, queue, web server, or runtime service registration

ARP-specific integration belongs in consuming packages such as `alex-patterson-webdev/app` or
`alex-patterson-webdev/laminas-event`.

## Core Concepts

### EventDispatcher

`Arp\EventDispatcher\EventDispatcher` implements `Psr\EventDispatcher\EventDispatcherInterface`.

It requires an `Arp\EventDispatcher\Listener\AddableListenerProviderInterface`, commonly
`Arp\EventDispatcher\Listener\ListenerProvider`.

```php
use Arp\EventDispatcher\EventDispatcher;
use Arp\EventDispatcher\Listener\ListenerProvider;

$provider = new ListenerProvider();
$dispatcher = new EventDispatcher($provider);

$event = new UserRegistered('alex@example.com');
$dispatcher->dispatch($event);
```

Dispatch behavior:

- `dispatch()` returns the same event object instance it receives.
- Listeners receive that same event object.
- Listener return values are ignored.
- Exceptions thrown by listeners propagate unchanged.
- Non-stoppable events call all matching listeners.
- `Psr\EventDispatcher\StoppableEventInterface` events stop later listeners when `isPropagationStopped()` returns
  `true`.

### ImmutableEventDispatcher

`Arp\EventDispatcher\ImmutableEventDispatcher` accepts any PSR listener provider and does not expose listener mutation
methods.

The dispatcher wrapper is immutable from its public API, but the provider object may still be mutable elsewhere if a
consumer keeps another reference to it.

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
```

`addListenersForEvent()` accepts an iterable of callables. Invalid entries throw
`Arp\EventDispatcher\Listener\Exception\EventListenerException`.

The provider uses exact event-name matching. Registering a listener for a parent class or interface does not match child
event objects unless a custom resolver returns that exact name.

Provider reads currently create missing listener collections. Treat that as intentional unless an implementation pass
explicitly changes and tests it.

### ListenerCollection And PriorityQueue

`Arp\EventDispatcher\Listener\ListenerCollection` stores listeners in a priority queue.

Ordering rules:

- Higher numeric priority runs before lower priority.
- Same-priority listeners run in insertion order.
- Iteration clones the queue before dispatch.

Because dispatch iterates over a cloned queue, listeners added during a dispatch do not affect the active dispatch. They
can affect later dispatches through the same provider.

### LazyListener

`Arp\EventDispatcher\Listener\LazyListener` creates a listener at dispatch time through a factory.

```php
use Arp\EventDispatcher\Listener\LazyListener;

$listener = new LazyListener($factory, 'createListener', 'handle');
```

If an explicit factory method is supplied, it is used before treating an invokable factory object as a generic callable.
The resolved listener may be callable itself or expose the configured listener method. Invalid factories or listeners
throw `EventListenerException`.

### EventNameResolver And NamedEvent

`Arp\EventDispatcher\Resolver\EventNameResolver` resolves event names as follows:

- string input is returned unchanged
- `EventNameAwareInterface` input returns `getEventName()`
- other objects resolve to `get_class($event)`

`Arp\EventDispatcher\Event\NamedEvent` is a convenience event for string event names:

```php
use Arp\EventDispatcher\Event\NamedEvent;

$provider->addListenerForEvent('user.registered', $listener);
$dispatcher->dispatch(new NamedEvent('user.registered'));
```

### Parameters And ImmutableParameters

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
```

Parameter keys must be strings. Numeric or non-string keys throw `InvalidArgumentException` with a clear message instead
of surfacing an accidental PHP type error.

`Arp\EventDispatcher\Event\ImmutableParameters` wraps a `ParametersInterface` and preserves the existing no-op mutation
behavior for setter and remover methods.

## Local Development

Use the Docker-backed PHP 8.4 wrappers for repeatable local validation:

```bash
bin/php -v
bin/composer install
bin/composer validate --strict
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

## Dependency Policy

Runtime dependencies should stay limited to low-level contracts used directly by the source code. This package should
not depend on ARP application, module, container implementation, database, queue, web server, or framework bootstrap
packages.

Development tooling is pinned through `composer.lock` for repeatable QA.

## Backwards-Compatibility Notes

The current modernized baseline is PHP 8.4. Public behavior intentionally preserved includes exact event-name matching,
listener priority ordering, same-priority insertion order, stoppable event short-circuiting, ignored listener return
values, unchanged listener exception propagation, provider read mutation, and listener additions during dispatch only
affecting later dispatches.
