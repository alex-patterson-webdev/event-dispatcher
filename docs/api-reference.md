---
title: API reference
nav_order: 10
---

# API reference

All classes are in the `Arp\EventDispatcher` namespace.

## Dispatchers

`EventDispatcher` and `ImmutableEventDispatcher` implement `Psr\EventDispatcher\EventDispatcherInterface`. Type-hint
that interface in your own code, because both classes are final.

| Constructor | Accepts |
| --- | --- |
| `new EventDispatcher(AddableListenerProviderInterface $listenerProvider)` | `ListenerProvider`, or your own class |
| `new ImmutableEventDispatcher(ListenerProviderInterface $listenerProvider)` | Any PSR-14 provider |

| Method | Purpose |
| --- | --- |
| `dispatch(object $event): object` | Call the matching listeners and return the same event |

## Register listeners

`EventDispatcher` and `Listener\ListenerProvider` both have these methods, from `Listener\AddListenerAwareInterface`.
`$event` is a class, an interface, an event name or an event object.

| Method | Purpose |
| --- | --- |
| <code>addListenerForEvent(object&#124;string $event, callable $listener, int $priority = 1): void</code> | Add one listener |
| <code>addListenersForEvent(object&#124;string $event, iterable $listeners, int $priority = 1): void</code> | Add several listeners with the same priority |

## Listener provider

`Listener\ListenerProvider` implements `Psr\EventDispatcher\ListenerProviderInterface`.

| Method | Purpose |
| --- | --- |
| `__construct(?EventNameResolverInterface $eventNameResolver = null)` | Optionally [change how events are named](listener-providers.md#change-how-events-are-named) |
| `getListenersForEvent(object $event): iterable` | Get the matching listeners, in order |

Subclasses can override these protected methods:

| Method | Purpose |
| --- | --- |
| `resolveEventNames(object $event): array` | Return every name that the event matches |
| `createListenerCollection(array $listeners = []): ListenerCollectionInterface` | Create the collection returned by `getListenersForEvent()` |

## Lazy listener

| Method | Purpose |
| --- | --- |
| <code>__construct(callable&#124;object $factory, ?string $factoryMethodName = null, ?string $listenerMethodName = null)</code> | Create a [lazy listener](lazy-listeners.md) |
| `__invoke(object $event): mixed` | Create the listener and call it |

The class is `Listener\LazyListener`.

## Events

| Class | Purpose |
| --- | --- |
| `Event\AbstractEvent` | A base class for events with [parameters](event-parameters.md) |
| `Event\NamedEvent` | An event with a [name](events.md#match-by-name) and parameters |

Both have these methods:

| Method | Purpose |
| --- | --- |
| `getParam(string $name, mixed $default = null): mixed` | Get one parameter |
| `setParam(string $name, mixed $value): void` | Set one parameter |
| `getParameters(): ParametersInterface` | Get the object that holds the parameters |
| `setParameters(ParametersInterface $params): void` | Replace that object |

`NamedEvent` also has `getEventName(): string`.

## Parameters

`Event\Parameters` and `Event\ImmutableParameters` implement `Event\ParametersInterface`. The methods marked with * do
nothing in `ImmutableParameters`.

| Method | Purpose |
| --- | --- |
| `hasParam(string $name): bool` | Check that a parameter exists, even if it is `null` |
| `getParam(string $name, mixed $default = null): mixed` | Get one parameter |
| `getParams(): array` | Get all parameters |
| `getKeys(): array` | Get the names |
| `getValues(): array` | Get the values |
| `count(): int` | Count the parameters |
| `isEmpty(): bool` | Check that there are no parameters |
| `setParam(string $name, mixed $value): void` * | Set one parameter |
| `setParams(array $params): void` * | Replace all parameters |
| `removeParam(string $name): bool` * | Remove one parameter, and return whether it existed |
| `removeParams(array $params = []): void` * | Remove the named parameters, or all of them |

## Interfaces to implement

| Interface | Method | Guide |
| --- | --- | --- |
| `Listener\AggregateListenerInterface` | `addListeners(AddListenerAwareInterface $collection): void` | [Group listeners](listener-providers.md#group-listeners-in-a-class) |
| `Resolver\EventNameAwareInterface` | `getEventName(): string` | [Name your own events](events.md#name-your-own-events) |
| `Resolver\EventNameResolverInterface` | <code>resolveEventName(string&#124;object $event): string</code> | [Change how events are named](listener-providers.md#change-how-events-are-named) |
| `Listener\AddableListenerProviderInterface` | Several | [Use another provider](listener-providers.md#use-another-provider) |

## Exceptions

See [Error handling](error-handling.md) for when each exception is thrown.
