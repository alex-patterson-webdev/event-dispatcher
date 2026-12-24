# Event Dispatcher Component Library Guidance

## Repository Role

- This repository is a pure PSR-oriented component library.
- Keep runtime code framework-agnostic and reusable by any PHP consumer.
- Do not add application bootstrap, configuration loading, container factories, database services, queue services, web
  server services, or application runtime wiring.

## Working Style

- Preserve public API unless an implementation prompt explicitly approves a change.
- Add characterization tests before changing dispatch, listener, resolver, or parameter behavior.
- Keep implementation slices small and reviewable.
- Prefer existing package patterns over new abstractions.
- Avoid broad formatting churn and unrelated cleanup.

## Behaviour To Treat As Intentional

- `dispatch()` returns the same event object instance it receives.
- Listeners receive the same event object.
- Listener return values are ignored.
- Listener exceptions propagate unchanged.
- Stoppable events prevent later listeners once propagation is stopped.
- Non-stoppable events call all matching listeners.
- Listener priority is higher-priority first.
- Same-priority listeners run in insertion order.
- Events match listeners registered for their event name, class, parent classes, and interfaces, as PSR-14 requires.
- Priority and insertion order apply across all matching listeners, and each registration is one call.
- `NamedEvent` and `EventNameAwareInterface` support string event names, in addition to matching by type.
- Provider reads store nothing, and return a new listener collection each time.
- Listeners added during dispatch do not affect the active dispatch, but may affect later dispatches.
- `Parameters` is string-keyed. An integer key is the same name as its numeric string, because PHP converts array keys.
  Other key types should fail with a clear exception.
- `LazyListener` always uses an explicit listener method, and uses an explicit factory method when the factory is an
  object, even when that listener or factory is invokable.
- `ImmutableParameters` setter/remover methods intentionally perform no mutation.
- `AggregateListenerInterface` is public extension API for aggregates that register listeners through an
  `AddListenerAwareInterface` boundary.
- `NamedEvent::$eventName` and `ListenerProvider::$eventNameResolver` are protected extension points. Preserve their
  subclass mutability; readonly or constructor-promotion changes require explicit compatibility approval.
- `ListenerProvider::resolveEventNames()` and `createListenerCollection()` are protected extension points.
- `PriorityQueue` is a final ordered-collection implementation because its comparison contract protects listener
  priority and same-priority insertion order.

## Validation

- Use the Docker-backed wrappers when available:
  - `bin/php`
  - `bin/composer`
  - `bin/qa`
- Default QA commands must be non-mutating:
  - `bin/composer test`
  - `bin/composer analyse`
  - `bin/composer cs-check`
  - `bin/composer qa`
- Use explicit mutating commands only when intended, such as `bin/composer cs-fix`.
- Before finishing implementation work, run `bin/qa`, or report clearly why it could not be run. It runs Composer
  validation and platform checks, PHPUnit, PHPStan, coding-standard checks, and a security audit.
- GitLab CI runs the same QA on PHP 8.4 for merge requests, `master`, and release tags.
- GitLab is the main repository. GitHub receives the same commits, where GitHub Actions runs QA on PHP 8.4 and 8.5, so
  everything committed must be safe to publish.
- `composer.lock` is committed as a reproducible development and validation artifact. It does not constrain the
  dependency graph selected by downstream consumers of this library.

## Documentation

- Document public concepts and intentional behavior when they change.
- Record every change that affects users in `CHANGELOG.md`.
- Keep the README short. Detailed documentation belongs in `docs/`, with one page per topic.
- Keep examples generic and focused on standalone component-library usage. Read each page as one PHP file: the test
  suite runs all of its PHP examples from top to bottom.
- Put code in a `php` or `bash` fence of three backticks that is not indented. The test suite rejects other ways of
  writing code, because it would not run them.
