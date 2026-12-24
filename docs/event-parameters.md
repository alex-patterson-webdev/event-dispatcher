---
title: Event parameters
nav_order: 8
---

# Event parameters

Parameters are named values that travel with an event. They suit events whose contents vary, such as
[named events](events.md#match-by-name).

When you know what an event contains, give your class typed properties instead. They are easier to read, and your editor
can check them.

## Read and change parameters

`NamedEvent` accepts parameters. To use them in your own event, extend `AbstractEvent`:

```php
use Arp\EventDispatcher\Event\AbstractEvent;

final class ImportFinished extends AbstractEvent
{
}

$event = new ImportFinished(['rows' => 120, 'source' => 'orders.csv']);

assert(120 === $event->getParam('rows'));

$event->setParam('rows', 121);

assert(121 === $event->getParam('rows'));
```

A missing parameter gives `null`, or the default that you supply:

```php
assert(null === $event->getParam('warnings'));
assert([] === $event->getParam('warnings', []));
```

The constructor of `AbstractEvent` accepts any iterable, or an object that implements `ParametersInterface`.
`NamedEvent` accepts only an array.

## Work with all parameters

`getParameters()` returns the `Parameters` object, which can be counted, iterated and used like an array:

```php
$parameters = $event->getParameters();

$parameters['warnings'] = null;

assert('orders.csv' === $parameters['source']);
assert(['rows', 'source', 'warnings'] === $parameters->getKeys());
assert(3 === count($parameters));
```

Use `hasParam()` to tell a parameter that is `null` from one that is missing. Unlike an array, `isset()` does the same:

```php
assert($parameters->hasParam('warnings'));
assert(isset($parameters['warnings']));
assert(!$parameters->hasParam('errors'));
```

## Remove parameters

```php
$parameters->removeParams(['rows', 'warnings']);

assert(['source' => 'orders.csv'] === $parameters->getParams());
```

**Without names, `removeParams()` removes every parameter.** An empty array counts as no names, so check a list that you
build in code before you pass it:

```php
$parameters->removeParams([]);

assert($parameters->isEmpty());
```

## Parameter names

Names are strings, and can be numeric:

```php
use Arp\EventDispatcher\Event\Parameters;

$parameters = new Parameters(['1' => 'one']);

assert('one' === $parameters->getParam('1'));
assert(['1'] === $parameters->getKeys());
```

PHP turns numeric array keys into integers, so `getParams()` and `foreach` give `1` instead of `'1'`. For this reason,
array access and `removeParams()` read an integer as the same name:

```php
assert('one' === $parameters[1]);

$parameters->removeParams([1]);

assert($parameters->isEmpty());
```

Methods that take one name, such as `getParam()`, need a string. If your file uses `strict_types`, convert an integer
first, for example `getParam((string) $id)`. See [Error handling](error-handling.md#a-parameter-name-is-not-valid) for
what happens with other types.

## Prevent changes

Wrap parameters in `ImmutableParameters` to stop listeners from changing them. **Changes are ignored without an error:**

```php
use Arp\EventDispatcher\Event\ImmutableParameters;

$original = new Parameters(['total' => 50]);
$event = new ImportFinished(new ImmutableParameters($original));

$event->setParam('total', 0);

assert(50 === $event->getParam('total'));
```

The wrapper does not copy the values. Changes to the original object are still visible:

```php
$original->setParam('total', 75);

assert(75 === $event->getParam('total'));
```

A listener can also replace the whole object with `setParameters()`. For values that must never change, use an event
with `readonly` properties.
