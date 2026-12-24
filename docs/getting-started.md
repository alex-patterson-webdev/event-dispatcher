---
title: Getting started
nav_order: 2
---

# Getting started

## Requirements

- PHP 8.4 or newer
- [Composer](https://getcomposer.org/)

The only other package it installs is `psr/event-dispatcher`.

## Installation

```bash
composer require alex-patterson-webdev/event-dispatcher
```

## Your first event

An event is an object that describes something that happened:

```php
final class UserRegistered
{
    /** @var list<string> */
    public array $messages = [];

    public function __construct(public readonly string $email)
    {
    }
}
```

A listener is any callable that receives the event. Create a dispatcher and register a listener for the event's class:

```php
use Arp\EventDispatcher\EventDispatcher;
use Arp\EventDispatcher\Listener\ListenerProvider;

require_once 'vendor/autoload.php';

$dispatcher = new EventDispatcher(new ListenerProvider());

$dispatcher->addListenerForEvent(
    UserRegistered::class,
    static function (UserRegistered $event): void {
        $event->messages[] = sprintf('Welcome, %s', $event->email);
    },
);
```

Dispatch the event where it happens. The listeners run before `dispatch()` returns:

```php
$event = new UserRegistered('ada@example.com');

$dispatcher->dispatch($event);

assert(['Welcome, ada@example.com'] === $event->messages);
```

`dispatch()` returns the object you gave it, so you can create, dispatch and read an event in one step:

```php
$messages = $dispatcher->dispatch(new UserRegistered('grace@example.com'))->messages;

assert(['Welcome, grace@example.com'] === $messages);
```

Values returned by listeners are ignored. To pass something back, change the event, as this listener does.

## Depend on the interface

Classes that only dispatch events should ask for the PSR-14 interface. They then work with any PSR-14 dispatcher:

```php
use Psr\EventDispatcher\EventDispatcherInterface;

final readonly class RegisterUser
{
    public function __construct(private EventDispatcherInterface $dispatcher)
    {
    }

    public function register(string $email): UserRegistered
    {
        $event = new UserRegistered($email);
        $this->dispatcher->dispatch($event);

        return $event;
    }
}

$event = (new RegisterUser($dispatcher))->register('alan@example.com');

assert(['Welcome, alan@example.com'] === $event->messages);
```

## Next steps

- [Events and matching](events.md) explains which listeners an event reaches.
- [Listener providers](listener-providers.md) explains how to organise listeners as an application grows.
