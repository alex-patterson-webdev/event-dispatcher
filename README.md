# ARP Event Dispatcher

[![QA](https://github.com/alex-patterson-webdev/event-dispatcher/actions/workflows/qa.yml/badge.svg)](https://github.com/alex-patterson-webdev/event-dispatcher/actions/workflows/qa.yml)
[![Latest version](https://img.shields.io/packagist/v/alex-patterson-webdev/event-dispatcher)](https://packagist.org/packages/alex-patterson-webdev/event-dispatcher)

A lightweight [PSR-14](https://www.php-fig.org/psr/psr-14/) event dispatcher and listener provider for PHP 8.4 and
newer.

It is small and predictable. Any object can be an event, listeners run in the order you choose, and there is nothing to
configure.

**[Read the documentation](https://alex-patterson-webdev.github.io/event-dispatcher/)**

## Installation

```bash
composer require alex-patterson-webdev/event-dispatcher
```

## Example

```php
use Arp\EventDispatcher\EventDispatcher;
use Arp\EventDispatcher\Listener\ListenerProvider;

final class UserRegistered
{
    /** @var list<string> */
    public array $messages = [];

    public function __construct(public readonly string $email)
    {
    }
}

$dispatcher = new EventDispatcher(new ListenerProvider());

$dispatcher->addListenerForEvent(
    UserRegistered::class,
    static function (UserRegistered $event): void {
        $event->messages[] = sprintf('Welcome, %s', $event->email);
    },
);

$event = $dispatcher->dispatch(new UserRegistered('ada@example.com'));

assert(['Welcome, ada@example.com'] === $event->messages);
```

## Features

- [Match events by type](https://alex-patterson-webdev.github.io/event-dispatcher/events.html): class, parent class or
  interface, as PSR-14 requires.
- [Match events by name](https://alex-patterson-webdev.github.io/event-dispatcher/events.html#match-by-name) when a
  class for each one would be too much.
- [Choose the order](https://alex-patterson-webdev.github.io/event-dispatcher/listener-order.html) with priorities.
- [Stop an event](https://alex-patterson-webdev.github.io/event-dispatcher/stopping-events.html) once it has an answer.
- [Create listeners only when they are
  needed](https://alex-patterson-webdev.github.io/event-dispatcher/lazy-listeners.html).
- [Group listeners, or use your own
  provider](https://alex-patterson-webdev.github.io/event-dispatcher/listener-providers.html).

## Upgrading

If you use version `3.0`, read the [upgrade
guide](https://alex-patterson-webdev.github.io/event-dispatcher/upgrading.html). Listeners for parent classes and
interfaces are now called. The [changelog](CHANGELOG.md) lists every change.

## Development

You need Docker. The scripts in `bin/` run PHP 8.4 in a container:

```bash
bin/composer install
bin/qa
```

`bin/qa` runs the tests, PHPStan, the coding standards checks and a security audit. The tests also run every PHP example
in this file and in `docs/`. Use `bin/composer cs-fix` to correct formatting, and `docker pull php:8.4-cli` to get the
latest PHP 8.4 release.

Please report security problems privately, as described in the
[security policy](https://github.com/alex-patterson-webdev/event-dispatcher/blob/master/SECURITY.md).

## License

This package is released under the [MIT License](LICENSE.md).
