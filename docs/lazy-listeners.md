---
title: Lazy listeners
nav_order: 7
---

# Lazy listeners

Some listeners are slow to create, for example because they need a database connection. `LazyListener` takes a factory
and waits until the event is dispatched before it creates the listener.

## Create a listener when it is needed

```php
use Arp\EventDispatcher\EventDispatcher;
use Arp\EventDispatcher\Listener\LazyListener;
use Arp\EventDispatcher\Listener\ListenerProvider;

final class InvoicePaid
{
    /** @var list<string> */
    public array $receipts = [];
}

final class SendReceipt
{
    public static int $created = 0;

    public function __construct(private readonly string $sender)
    {
        self::$created++;
    }

    public function __invoke(InvoicePaid $event): void
    {
        $event->receipts[] = sprintf('Sent by %s', $this->sender);
    }
}

$dispatcher = new EventDispatcher(new ListenerProvider());

$dispatcher->addListenerForEvent(
    InvoicePaid::class,
    new LazyListener(static fn (): SendReceipt => new SendReceipt('billing@example.com')),
);

assert(0 === SendReceipt::$created);

$event = $dispatcher->dispatch(new InvoicePaid());

assert(1 === SendReceipt::$created);
assert(['Sent by billing@example.com'] === $event->receipts);
```

The factory is called without arguments. To create the listener with a dependency injection container, fetch it inside
the closure, for example `static fn (): SendReceipt => $container->get(SendReceipt::class)`.

## Keep the listener

The factory runs each time an event is dispatched:

```php
$dispatcher->dispatch(new InvoicePaid());

assert(2 === SendReceipt::$created);
```

If creating the listener is slow and events are frequent, keep it in the factory. A container that shares its services
does this for you.

```php
SendReceipt::$created = 0;

$dispatcher = new EventDispatcher(new ListenerProvider());
$dispatcher->addListenerForEvent(
    InvoicePaid::class,
    new LazyListener(static function (): SendReceipt {
        static $listener = null;

        return $listener ??= new SendReceipt('billing@example.com');
    }),
);

$dispatcher->dispatch(new InvoicePaid());
$dispatcher->dispatch(new InvoicePaid());

assert(1 === SendReceipt::$created);
```

## Choose the methods to call

By default, the factory and the listener are called directly. Give method names to call those instead:

| Argument | Type | Purpose |
| --- | --- | --- |
| `$factory` | callable or object | Creates the listener |
| `$factoryMethodName` | `string` or `null` | The method to call when the factory is an object. Leave it out for a closure |
| `$listenerMethodName` | `string` or `null` | The method to call on the listener |

```php
final class InvoiceListener
{
    public function onPaid(InvoicePaid $event): void
    {
        $event->receipts[] = 'Recorded';
    }
}

final class InvoiceListenerFactory
{
    public function create(): InvoiceListener
    {
        return new InvoiceListener();
    }
}

$listener = new LazyListener(new InvoiceListenerFactory(), 'create', 'onPaid');

$event = new InvoicePaid();
$listener($event);

assert(['Recorded'] === $event->receipts);
```

A method that you name is used even if the factory object or the listener can also be called directly.

A factory can also be a callable string or array, such as `[$factory, 'create']`. It already names its method, so
`$factoryMethodName` is ignored.

## When a listener cannot be created

A wrong method name is reported when the event is dispatched, not when you register the listener. Only a factory that is
neither callable nor an object fails at once. See
[Error handling](error-handling.md#a-lazy-listener-cannot-be-created).
