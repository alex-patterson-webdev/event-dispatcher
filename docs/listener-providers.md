---
title: Listener providers
nav_order: 6
---

# Listener providers

A dispatcher calls listeners. A listener provider finds them. `ListenerProvider` is the one included in this package.

`EventDispatcher` passes the listeners you add on to its provider, so these two do the same:

```php
use Arp\EventDispatcher\EventDispatcher;
use Arp\EventDispatcher\Listener\ListenerProvider;

final class AccountOpened
{
}

$log = [];
$provider = new ListenerProvider();
$dispatcher = new EventDispatcher($provider);

$dispatcher->addListenerForEvent(AccountOpened::class, static function () use (&$log): void {
    $log[] = 'through the dispatcher';
});
$provider->addListenerForEvent(AccountOpened::class, static function () use (&$log): void {
    $log[] = 'through the provider';
});

$dispatcher->dispatch(new AccountOpened());

assert(['through the dispatcher', 'through the provider'] === $log);
```

## Group listeners in a class

Implement `AggregateListenerInterface` to keep related listeners together:

```php
use Arp\EventDispatcher\Listener\AddListenerAwareInterface;
use Arp\EventDispatcher\Listener\AggregateListenerInterface;

final class AccountClosed
{
}

final class AccountListeners implements AggregateListenerInterface
{
    /** @var list<string> */
    public array $log = [];

    public function addListeners(AddListenerAwareInterface $collection): void
    {
        $collection->addListenerForEvent(AccountOpened::class, $this->sendWelcome(...));
        $collection->addListenerForEvent(AccountClosed::class, $this->sendGoodbye(...), 10);
    }

    private function sendWelcome(AccountOpened $event): void
    {
        $this->log[] = 'welcome';
    }

    private function sendGoodbye(AccountClosed $event): void
    {
        $this->log[] = 'goodbye';
    }
}
```

Call `addListeners()` with the dispatcher or the provider:

```php
$accountListeners = new AccountListeners();
$accountListeners->addListeners($dispatcher);

$dispatcher->dispatch(new AccountOpened());
$dispatcher->dispatch(new AccountClosed());

assert(['welcome', 'goodbye'] === $accountListeners->log);
```

## Prevent new listeners

`ImmutableEventDispatcher` can dispatch events but has no methods for adding listeners. Use it when listeners should be
registered in one place only:

```php
use Arp\EventDispatcher\ImmutableEventDispatcher;

$log = [];
$readOnly = new ImmutableEventDispatcher($provider);

$readOnly->dispatch(new AccountOpened());

assert(['through the dispatcher', 'through the provider'] === $log);
```

Listeners added to the provider later still take effect.

## See which listeners match

`getListenersForEvent()` returns the listeners in the order they would run:

```php
$listeners = $provider->getListenersForEvent(new AccountOpened());

assert(3 === count($listeners));
```

You receive a new collection each time, and can loop over it more than once. Adding a listener to it does not affect the
provider, or a loop that has already started.

## Change what matches

### Change how events are named

An event is named after its class, unless it [has its own name](events.md#name-your-own-events). To use another rule,
implement `EventNameResolverInterface` and give it to the provider. This one uses the short class name:

```php
use Arp\EventDispatcher\Resolver\EventNameResolverInterface;

final class ShortNameResolver implements EventNameResolverInterface
{
    public function resolveEventName(string|object $event): string
    {
        return is_string($event) ? $event : new \ReflectionClass($event)->getShortName();
    }
}

$log = [];
$dispatcher = new EventDispatcher(new ListenerProvider(new ShortNameResolver()));

$dispatcher->addListenerForEvent('AccountOpened', static function () use (&$log): void {
    $log[] = 'short name';
});

$dispatcher->dispatch(new AccountOpened());

assert(['short name'] === $log);
```

The resolver is also used when you register a listener, so it must return a string unchanged for class names to work.
Events still reach listeners for their class, parent classes and interfaces.

A class that extends `ListenerProvider` can also replace the resolver later, through the protected `$eventNameResolver`
property. Listeners that are already registered keep the name they were registered with.

### Match only the event name

Extend `ListenerProvider` and override `resolveEventNames()`, which returns every name that an event matches. This
provider ignores parent classes and interfaces:

```php
final class ExactListenerProvider extends ListenerProvider
{
    protected function resolveEventNames(object $event): array
    {
        return [$this->eventNameResolver->resolveEventName($event)];
    }
}

interface AuditEvent
{
}

final class PasswordChanged implements AuditEvent
{
}

$exact = new ExactListenerProvider();
$exact->addListenerForEvent(AuditEvent::class, static fn (): null => null);

assert(0 === count($exact->getListenersForEvent(new PasswordChanged())));
```

PSR-14 requires providers to match parent classes and interfaces, so do this only where you need it.

## Use your own listener collection

Extend `ListenerProvider` and override `createListenerCollection()` to return your own `ListenerCollectionInterface`.
The provider calls it each time an event needs its listeners, then calls `addListener()` for each one that matches:

```php
use Arp\EventDispatcher\Listener\ListenerCollection;
use Arp\EventDispatcher\Listener\ListenerCollectionInterface;

final class LoggingCollection extends ListenerCollection
{
    /** @var list<int> */
    public static array $priorities = [];

    public function addListener(callable $listener, int $priority = 1): void
    {
        self::$priorities[] = $priority;

        parent::addListener($listener, $priority);
    }
}

final class LoggingProvider extends ListenerProvider
{
    protected function createListenerCollection(array $listeners = []): ListenerCollectionInterface
    {
        return new LoggingCollection($listeners);
    }
}

$logging = new LoggingProvider();
$logging->addListenerForEvent(AccountOpened::class, static fn (): null => null, 5);

assert([] === LoggingCollection::$priorities);

$logging->getListenersForEvent(new AccountOpened());

assert([5] === LoggingCollection::$priorities);
```

**Return a new collection each time.** If you return the same one again, every listener is added to it again.

## Use another provider

`ImmutableEventDispatcher` accepts any PSR-14 provider, including one of your own:

```php
use Psr\EventDispatcher\ListenerProviderInterface;

final class DebugProvider implements ListenerProviderInterface
{
    /** @var list<string> */
    public array $seen = [];

    public function getListenersForEvent(object $event): iterable
    {
        yield function (object $event): void {
            $this->seen[] = $event::class;
        };
    }
}

$debug = new DebugProvider();
new ImmutableEventDispatcher($debug)->dispatch(new AccountClosed());

assert([AccountClosed::class] === $debug->seen);
```

To use your provider with `EventDispatcher`, implement `AddableListenerProviderInterface`, which adds the methods for
registering listeners.
