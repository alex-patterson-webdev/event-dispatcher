# Changelog

All notable changes to this project will be documented in this file.

## [Unreleased]

### Fixed

- Correct the documentation on when a parameter name causes a `TypeError`, which depends on `strict_types`.
- Add two protected members to the API reference: `AbstractEventDispatcher::isPropagationStopped()` and the `$params`
  property of `ParametersAwareTrait`.

## [5.0.0] - 2026-12-24

### Added

- Call the listeners registered for an event's parent classes and interfaces, as PSR-14 requires. Priority, then the
  order added, applies across all matching listeners.
- Add the protected method `ListenerProvider::resolveEventNames()`, which subclasses can override to change which
  listeners match an event.
- Add a GitHub Actions workflow that runs the QA suite on PHP 8.4 and 8.5.
- Add a security policy and this changelog.
- Add a documentation site in `docs/`, and a test that runs every PHP example in it and in the README.

### Changed

- **Breaking:** a listener registered for a parent class or an interface is now called for child events. Previously,
  only the exact event name matched. To keep exact matching, override `ListenerProvider::resolveEventNames()`.
- **Breaking:** `NamedEvent` and other events that supply their own name also reach the listeners registered for their
  class, parent classes and interfaces.
- **Breaking:** `ListenerProvider::getListenersForEvent()` returns a new collection each time. Adding a listener to that
  collection no longer adds it to the provider.
- **Breaking:** `ListenerProvider` calls `createListenerCollection()` each time an event needs its listeners, and fills
  the collection with `addListener()`. Previously, it created one collection for each event name, and filled it when
  listeners were registered. Subclasses must return a new collection each time.
- `Parameters` accepts integer keys, and treats them as the same name as the numeric string. Version `4.0.0` threw an
  `InvalidArgumentException`.
- **Breaking:** `LazyListener` throws an `EventListenerException` when it is given a listener method that the listener
  does not have. Previously, the method was ignored if the listener was callable.
- Exclude development files, including tests and tool configuration, from the installed Composer package.
- Select development tools for PHP 8.4.1, the first stable PHP 8.4 release. The package still supports `>=8.4`.

### Removed

- **Breaking:** remove the protected property `ListenerProvider::$collections`.

### Fixed

- Correct README examples that did not work as written. Detailed documentation moves from the README to `docs/`.
- Accept numeric parameter names, such as `'1'`, in every `Parameters` method, and return them from `getKeys()` as
  strings. Previously, `setParams()` and `removeParams()` failed after a numeric name had been set.
- Check every name given to `Parameters::removeParams()` before removing any of them.
- Call the listener method given to `LazyListener` when the listener is also invokable.
- Stop `ListenerProvider` keeping an empty collection for every event name it is asked about, which used more and more
  memory in long-running processes.

### Security

- Update the locked development tools, including Symfony Filesystem 8.2.2 (CVE-2026-135803). Runtime dependencies are
  unchanged.

## [4.0.0] - 2026-08-25

This version was not published on Packagist. Its changes are included in `5.0.0`.

### Changed

- **Breaking:** require PHP 8.4 or newer.
- **Breaking:** `Parameters` throws an `InvalidArgumentException` for keys that are not strings, instead of a
  `TypeError`.
- **Breaking:** adding a list that contains a listener that is not callable throws an `EventListenerException`, instead
  of a `TypeError`.
- Name the class, instead of only `object` or `array`, when `LazyListener` reports a method that is not callable.

### Fixed

- Keep the parameters of events that are created with a generator, or another iterable that is not an array or a
  `ParametersInterface` object. They were ignored.
- Call the factory method given to `LazyListener` when the factory is also invokable.

## Earlier versions

Versions up to `3.0.0` are listed on the
[GitHub releases page](https://github.com/alex-patterson-webdev/event-dispatcher/releases), without their changes.
