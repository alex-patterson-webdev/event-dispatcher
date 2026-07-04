# Event Dispatcher Component Library Guidance

## Repository Role

- This repository is a pure PSR-oriented component library.
- It is not an ARP application module.
- Keep runtime code framework-agnostic and reusable by ARP and non-ARP consumers.
- Do not add `src/Module.php`, `config/module.config.php`, ARP bootstrap integration, ARP/Laminas container factories,
  database services, queue services, web server services, or application runtime wiring.
- ARP and Laminas integration belongs in consuming packages such as `app` or `laminas-event`.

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
- Event-name matching is exact. Do not change it to inheritance or interface matching without explicit approval.
- `NamedEvent` and `EventNameAwareInterface` support string event names.
- Provider reads currently create missing listener collections.
- Listeners added during dispatch do not affect the active dispatch, but may affect later dispatches.
- `Parameters` is string-keyed. Invalid keys should fail with a clear exception.
- `ImmutableParameters` setter/remover methods intentionally perform no mutation.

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
- Before finishing implementation work, run PHPUnit, PHPStan, and coding-standard checks, or report clearly why they could
  not be run.

## Documentation

- Document public concepts and intentional behavior when they change.
- Keep README guidance focused on component-library usage and boundaries.
- Treat this repository as a component-library skeleton reference alongside `alex-patterson-webdev/middleware`.
