---
title: API reference
nav_order: 10
---

# API reference

This page lists the classes and interfaces that you can use or extend, with their own constructors and methods. All of
them are in the `Arp\EventDispatcher` namespace.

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

To write your own dispatcher, extend `AbstractEventDispatcher` and return a provider from its protected method
`getListenerProvider(): ListenerProviderInterface`. Subclasses can also use or override this protected method:

| Method | Purpose |
| --- | --- |
| `isPropagationStopped(object $event): bool` | Check if the event is stopped. It is called before the first listener and after each one |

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
| `__construct(?EventNameResolverInterface $eventNameResolver = null)` | Optionally [change how events are named](listener-providers.md#change-how-events-are-named). The default is `Resolver\EventNameResolver` |
| `getListenersForEvent(object $event): iterable` | Get the matching listeners, in order |

Subclasses can also use these protected members:

| Member | Purpose |
| --- | --- |
| `$eventNameResolver` | The current name resolver, which can be replaced |
| `resolveEventNames(object $event): array` | Return every name that the event [matches](listener-providers.md#match-only-the-event-name) |
| `createListenerCollection(array $listeners = []): ListenerCollectionInterface` | Create a new [collection](listener-providers.md#use-your-own-listener-collection) each time |

## Listener collection

`Listener\ListenerCollection` implements `Listener\ListenerCollectionInterface`. It is what `getListenersForEvent()`
returns, and can be counted and iterated.

| Method | Purpose |
| --- | --- |
| `__construct(iterable $listeners = [])` | Optionally add listeners with the default priority |
| `addListener(callable $listener, int $priority = 1): void` | Add one listener |
| `addListeners(iterable $listeners, int $priority = 1): void` | Add several listeners with the same priority |

`Listener\PriorityQueue` keeps the listeners in [order](listener-order.md). It is final, so that subclasses cannot
change that order.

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

| Constructor | Accepts |
| --- | --- |
| `AbstractEvent::__construct(iterable $params = [])` | Any iterable, including a `ParametersInterface` object |
| `NamedEvent::__construct(string $eventName, array $params = [])` | A name, and an array of parameters |

Both classes have these methods, from `Event\ParametersAwareInterface`:

| Method | Purpose |
| --- | --- |
| `getParam(string $name, mixed $default = null): mixed` | Get one parameter |
| `setParam(string $name, mixed $value): void` | Set one parameter |
| `getParameters(): ParametersInterface` | Get the object that holds the parameters |
| `setParameters(ParametersInterface $params): void` | Replace that object |

`NamedEvent` also has `getEventName(): string`. Subclasses can change the name through the protected `$eventName`
property.

If your event already extends another class, use `Event\ParametersAwareTrait` to add the parameter methods. Call
`setParameters()` in your constructor, because the trait starts without any.

`AbstractEvent` and `NamedEvent` use this trait too. Subclasses, and classes that use the trait, can also use its
protected property `ParametersInterface $params`, which is the object that holds the parameters.

## Parameters

`Event\Parameters` and `Event\ImmutableParameters` implement `Event\ParametersInterface`.

| Constructor | Purpose |
| --- | --- |
| `new Parameters(array $params = [])` | Parameters that can change |
| `new ImmutableParameters(ParametersInterface $parameters)` | A wrapper that [ignores changes](event-parameters.md#prevent-changes) |

Both have the methods below, and can be used with `foreach`, `isset()`, `unset()` and array access such as
`$parameters['name']`. In `ImmutableParameters`, the methods marked with * change nothing, and `removeParam()` always
returns `false`.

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

- `Listener\Exception\EventListenerException`
- `Resolver\Exception\EventNameResolverException`

See [Error handling](error-handling.md) for when they are thrown.
