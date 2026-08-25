<!-- ARP-STANDARDS:BEGIN -->
# ARP Development Standards

This section is generated from the central ARP development standards package. Do not edit it directly.

## Authority

- Package: `alex-patterson-webdev/development-standards`
- Release: `0.7.1`
- Composer reference: tag `0.7.1`
- Release manifest: `standards/release.json`
- Rule registry: `standards/registry.json`
- Composition contract: `standards/composition.json`

## Active composition

- Primary profile: `component-library`
- Roles: none
- Capabilities: none
- Governed exceptions: none

## Testing boundary

- This package is unit-only. Do not add integration suites, framework/application boot tests, or real HTTP, network, filesystem, process, database, queue, worker, or external-service effects.
- Test component classes and public behaviour directly, with side-effecting collaborators replaced by test doubles.

## Resolved normative guidance

107 accepted rules apply. Cite their stable identifiers when designing, generating, assessing, or correcting code.

- **COMPONENT-002 — Component test and analysis roots** (`MUST include supported roots.`; release:0.7.1, profile:component-library): Component profiles identify all production and maintained test roots, including documented compatibility paths.
- **DESIGN-001 — Interfaces represent real boundaries** (`MUST.`; release:0.7.1, base): An interface must end in `Interface` and must be used as a production dependency or return contract, be implemented by multiple production types, be declared as an integration boundary, or be declared as public extension API. Every interface method must belong to that declared boundary; public APIs with no internal consumer require an explicit public-contract declaration.
- **DESIGN-002 — Finality follows the extension contract** (`SHOULD / MUST NOT choose solely for tests.`; release:0.7.1, base): Classes are non-final unless a narrower accepted rule requires finality. A final non-value service or collaborator must implement one or more interfaces that collectively cover every public operational method. Value categories, deliberate extension closure, and framework-required exceptions must be declared. A change that removes finality must record an approved production-design rationale in change metadata; test convenience alone is not a valid rationale. FACTORY-027 remains the narrower rule for concrete factories.
- **DESIGN-003 — Readonly follows immutability** (`SHOULD / SHOULD NOT by default.`; release:0.7.1, base): Class-level readonly is permitted for value categories identified by an approved namespace, interface, or declaration. A readonly service outside those categories must declare a fixed-state contract and satisfy interface coverage for every public operation. A declared builder or stateful category must not be readonly. This is a structural contract and does not claim deep immutability of referenced objects.
- **DESIGN-006 — Abstractions require demonstrated value** (`SHOULD / SHOULD NOT abstract speculatively.`; release:0.7.1, base): A shared abstraction requires at least three production consumers with the same documented, versioned input, output, and error contract, or a declared public extension or framework port. An abstraction with zero or one production consumer and no such declared contract is speculative and prohibited; extraction for two production consumers requires a governed exception until a third consumer adopts the same contract.
- **DESIGN-007 — Public compatibility is deliberate** (`MUST`; release:0.7.1, base): Preserve public classes, interfaces, namespaces, configuration keys, lifecycle contracts, and documented behaviour unless a breaking change is explicitly approved with migration impact and release intent; project-specific compatibility promises remain local.
- **COMPONENT-001 — Independently usable component boundary** (`MUST`; release:0.7.1, profile:component-library): A component library remains independently usable and does not inherit ARP application or module bootstrapping requirements merely because ARP projects consume it; additional capabilities must be activated explicitly.
- **PROP-001 — Consumer composition manifest** (`MUST`; release:0.7.1, governance): Each consumer must commit `.arp/standards.json` containing the standards package and release, source provenance, primary profile, roles, capabilities, governed exceptions, and effective projection hashes.
- **PROP-002 — Root AGENTS.md projection** (`MUST`; release:0.7.1, governance): Each consumer must have a root `AGENTS.md` containing an actionable generated central section and a protected project-local section that refreshes cannot silently overwrite.
- **PROP-003 — Tool configuration projection** (`MUST`; release:0.7.1, governance): Consumers must receive versioned generated projections for formatter, static-analysis, testing, and QA configuration; local overrides must declare a path, compatibility, or capability reason.
- **PROP-004 — GitLab baseline propagation** (`MUST`; release:0.7.1, governance): Consumers must receive a versioned central GitLab include or approved equivalent, select their profile and capabilities explicitly, and run the canonical validation outcomes; other CI providers are outside the supported baseline.
- **PROP-005 — Update, drift, and controlled propagation** (`MUST`; release:0.7.1, governance): Consumers must provide preview, update, and check operations backed by composition manifests and projection hashes; refreshes must fail on unknown or conflicting state and must preserve local content without silent overwrite or broad backfill.
- **GOV-001 — Central authority and projections** (`MUST`; release:0.7.1, governance): The central development-standards repository owns shared rule meaning; consumer documents, configuration, and helpers are derived projections.
- **GOV-002 — Declared consumer composition** (`MUST`; release:0.7.1, governance): Every consumer declares one primary profile plus its applicable roles, capabilities, and governed exceptions.
- **GOV-003 — Exactly one primary profile** (`MUST`; release:0.7.1, governance): A consumer selects exactly one primary profile: framework, application, reusable module, or component library.
- **GOV-004 — Explicit capability activation** (`MUST`; release:0.7.1, governance): Capabilities are activated explicitly; detection may recommend a capability but must not activate normative requirements silently.
- **GOV-005 — Project-local authority boundary** (`MUST`; release:0.7.1, governance): The owning project remains authoritative for its exact public API, domain vocabulary, operational contracts, deployment contracts, and compatibility promises.
- **GOV-006 — Governed shared-rule exceptions** (`MUST`; release:0.7.1, governance): A narrower layer may vary an overridable shared rule only through an owned exception containing the required scope, rationale, enforcement, review, and migration metadata.
- **GOV-007 — Protected invariants** (`MUST`; release:0.7.1, governance): Safety, secret protection, destructive-action, evidence-boundary, and truthful-reporting invariants cannot be overridden by a consumer exception.
- **GOV-008 — Undeclared collision is an error** (`MUST`; release:0.7.1, governance): A collision between composed requirements must not be resolved by file order, specificity, copy age, or silent tool precedence.
- **GOV-009 — Root instruction entry point** (`MUST`; release:0.7.1, governance): Every supported project exposes an obvious root AGENTS.md entry point, or an explicitly approved equivalent, for contributors and coding agents.
- **GOV-010 — Pre-install operative availability** (`MUST`; release:0.7.1, governance): Applicable operative requirements are actionable before dependency installation and without requiring access to another working copy.
- **GOV-011 — Standards discoverability** (`MUST`; release:0.7.1, governance): Consumers can discover applicable base, profile, capability, testing, factory, and QA requirements even when they do not duplicate a local docs/standards directory.
- **GOV-012 — Protected local requirements** (`MUST`; release:0.7.1, governance): Shared refreshes preserve separately identifiable project-owned API, domain, operational, deployment, and compatibility requirements.
- **GOV-013 — Inspectable effective composition** (`MUST`; release:0.7.1, governance): Consumers can inspect their standards source and version, primary profile, overlays, capabilities, exceptions, and effective projections.
- **GOV-014 — Detectable drift and unsupported state** (`MUST`; release:0.7.1, governance): Missing or stale projections and unsupported configurations, commands, or CI must be detectable.
- **GOV-015 — Canonical QA and GitLab outcome** (`MUST`; release:0.7.1, governance): Consumers expose the applicable stable non-mutating validation commands, complete QA outcome, and minimum GitLab validation pipeline.
- **GOV-016 — Generator projection authority** (`MUST`; release:0.7.1, governance): Central generators and skeletons own generated standards, identity conversion, and acceptance helpers; consumer copies are derived projections.
- **GOV-017 — No silent broad backfill** (`MUST`; release:0.7.1, governance): Every shared update must originate from a versioned standards release, provide a non-mutating preview, and write only centrally managed paths whose recorded previous projection hash still matches. A consumer-owned or locally changed path must cause a conflict failure. Multi-project adoption requires an explicit target cohort; an expedited security release must preserve the same versioning, preview, hash-protection, and targeting requirements.
- **PHP-CODE-001 — PSR-12 baseline** (`MUST.`; release:0.7.1, base): PHP code uses PSR-12 as its baseline formatting standard.
- **PHP-CODE-002 — Short array syntax** (`MUST.`; release:0.7.1, base): PHP arrays use short `[]` syntax.
- **PHP-CODE-003 — Single-quoted strings** (`MUST with semantic exceptions.`; release:0.7.1, base): Use single-quoted strings when PHP semantics do not require interpolation or escape behavior better served by double quotes.
- **PHP-CODE-004 — Property separation** (`MUST.`; release:0.7.1, base): Separate class properties with one blank line.
- **PHP-CODE-005 — Unused imports** (`MUST.`; release:0.7.1, base): Remove unused imports.
- **PHP-CODE-006 — Root-namespace classes and constants** (`MUST NOT import.`; release:0.7.1, base): Do not import root-namespace classes, interfaces, traits, or enums; reference those type symbols with a leading namespace separator. Do not import global constants or prefix them, and do not import PHP native functions or prefix their calls.
- **PHP-CODE-007 — Function imports and prefixes** (`MUST NOT.`; release:0.7.1, base): Do not import PHP native functions and do not prefix native function calls with a namespace separator.
- **PHP-CODE-008 — Multiline trailing commas** (`MUST.`; release:0.7.1, base): Use trailing commas in supported multiline arrays, destructuring, arguments, parameters, and match arms.
- **PHP-CODE-009 — Chained `new` expressions** (`MUST.`; release:0.7.1, base): When the declared PHP compatibility profile supports it, chained object construction MUST use the direct form `new Foo()->method()` with constructor parentheses; do not wrap the `new` expression in parentheses.
- **PHP-CODE-010 — Readable line wrapping** (`SHOULD wrap for readability; MUST NOT impose a hard maximum.`; release:0.7.1, base): PHP follows PSR-12 line-length semantics: there is no hard maximum, 120 characters is the soft limit, and longer lines should be wrapped when doing so improves readability.
- **PHP-CODE-011 — Fluent-chain layout** (`SHOULD.`; release:0.7.1, base): A fluent chain of at most three calls must remain on one line when the complete statement fits the accepted line limit and every argument is a literal, variable, property, or constant. A chain must be multiline when it has four or more calls, exceeds the line limit, or contains a closure, array, nested call, or other compound argument; every call in a multiline chain must occupy its own line.
- **PHP-CODE-012 — Formatted strings** (`SHOULD.`; release:0.7.1, base): PHP variable interpolation is prohibited. Concatenation is permitted only for one dynamic scalar expression with at most one literal prefix and one literal suffix and no formatting or nested transformation. Every other templated string must use `sprintf()` with a single-quoted template. A logger message must be complete without logger-specific placeholder replacement; separate structured context remains permitted.
- **PHP-CODE-013 — No positional multiple-result contracts** (`SHOULD NOT.`; release:0.7.1, base): A method must not expose a fixed positional array whose positions represent independently meaningful returned results. Such results must use focused methods or a named result type. Element count alone never triggers this rule. A fixed positional return is permitted when it has one declared homogeneous list or sequence contract such as `list<T>`, including coordinates, vectors, matrices, colours, and ranges. Associative maps, serialized data, configuration data, database rows, external-API payloads, PHP callable arrays, and governed framework or inherited compatibility contracts are excluded. Direct destructuring is permitted for a declared homogeneous sequence and prohibited when it consumes independently typed positional results.
- **PHP-CODE-015 — Equality and Yoda conditionals** (`SHOULD.`; release:0.7.1, base): Yoda ordering is permitted only with strict `===` or `!==` comparisons against `null`, a boolean, an integer or float literal, or `[]`. Comparisons with strings, constants, enums, named values, non-empty arrays, or compound expressions and every relational comparison must use subject-left ordering. Yoda ordering is permitted rather than mandatory for the approved literal set.
- **PHP-CODE-016 — Relational comparison orientation** (`SHOULD.`; release:0.7.1, base): Write `<`, `>`, `<=`, and `>=` with the subject expression on the left and boundary on the right.
- **PHP-CODE-017 — Readonly properties** (`SHOULD.`; release:0.7.1, base): A typed property assigned exactly once through constructor assignment or promotion and never subsequently assigned, unset, or passed by reference must be readonly. A framework, persistence, serialization, reflection, lazy-initialization, or deliberately mutable property requires an applicable declaration or governed exception. This is a structural reassignment contract; class-level readonly remains governed by DESIGN-003 and does not imply deep immutability.
- **PHP-CODE-018 — Constructor property promotion** (`SHOULD.`; release:0.7.1, base): A constructor parameter whose only use is an unconditional assignment to a same-named instance property must be promoted. An explicit property remains required for transformed or conditional assignment and for declared framework, persistence, serialization, reflection, or separately attributed or documented state. This is a blocking diagnostic and does not authorize an indiscriminate automatic rewrite.
- **PHP-CODE-019 — Typed-property initialization** (`MUST.`; release:0.7.1, base): Initialize typed properties on every accepted constructor path, including empty collections.
- **PHP-CODE-020 — Readonly collection construction** (`SHOULD.`; release:0.7.1, profile:component-library): Build a readonly collection in a local indexed array and assign its property once.
- **PHP-CODE-021 — Nullable parameter behavior** (`MUST NOT.`; release:0.7.1, base): Do not declare a parameter nullable unless `null` has defined, supported behavior.
- **PHP-CODE-022 — Test-framework-driven design** (`MUST NOT.`; release:0.7.1, base): A production interface must have production usage or an accepted public contract. Removing `final` or `readonly` requires recorded change metadata containing a production-design rationale and corresponding production contract change. Test doubles targeting a declared immutable value category are prohibited and tests must use real instances; test-framework convenience alone is not a valid rationale.
- **PHP-CODE-024 — Guard-clause grouping** (`SHOULD.`; release:0.7.1, base): Every adjacent standalone `if` statement must have exactly one blank line before the next standalone `if`. An `if`/`elseif`/`else` chain is one control structure and must not contain blank lines between its branches. When normal processing continues after the final guard, exactly one blank line must follow it.
- **PHP-CODE-025 — Exception-construction layout** (`SHOULD.`; release:0.7.1, base): A function, method, or static call, concatenation, array, object creation, ternary, match, or binary expression used as an exception-constructor argument must begin on its own indented argument line. A nested `sprintf()` always follows that layout. Literals, variables, and constants may remain inline when the complete statement fits the line limit; a multiline constructor uses one argument per line and trailing commas.
- **PHP-CODE-027 — Formatter ownership** (`MUST for tool ownership, candidate.`; release:0.7.1, base): PHP CS Fixer owns automatic PHP formatting. Complementary diagnostics must not introduce overlapping automatic formatting ownership.
- **PHP-CODE-028 — Risky fixer policy** (`MUST NOT enable indiscriminately.`; release:0.7.1, base): Keep risky PHP CS Fixer rules disabled unless individual risky rules are deliberately reviewed and accepted.
- **PHP-CODE-029 — Exception messages at the throw site** (`SHOULD.`; release:0.7.1, base): Construct exception messages at the throw site rather than adding static message-factory methods to exception classes.
- **PHP-CODE-030 — Multiline array bracket layout** (`SHOULD.`; release:0.7.1, base): When an indexed or valued array is formatted across multiple lines, place its opening and closing brackets on their own lines.
- **PHP-CODE-031 — Simple exception-message punctuation** (`SHOULD NOT.`; release:0.7.1, base): A simple literal exception message SHOULD NOT end with a period.
- **PHP-CODE-032 — Loop collection locality** (`SHOULD NOT.`; release:0.7.1, base): Do not construct an array literal in a loop statement; assign the collection to a local variable before iterating.
- **PHP-CODE-033 — Detailed array-shape annotations** (`SHOULD NOT.`; release:0.7.1, base): PHPDoc array-shape annotations that explicitly declare internal keys and value types are prohibited unless a governed exception selects `external-payload`, `framework-contract`, `configuration-schema`, or `static-analysis-compatibility` and records why a maintained named type is unsuitable. This annotation-style rule does not itself prescribe replacement code or require a value object.
- **QA-001 — Semantic command contract** (`MUST expose accepted outcomes.`; release:0.7.1, base): Expose stable project commands for unit tests, static analysis, style checking, style fixing, a non-mutating developer check, and a complete QA gate, while allowing implementation details to vary by supported compatibility profile.
- **QA-002 — Non-mutating check commands** (`MUST NOT mutate validation input.`; release:0.7.1, base): Commands named `check`, `qa`, `test`, `analyse`, or `style check` must not rewrite source or configuration; automatic style fixes run only through the explicit `style fix` command.
- **QA-003 — PHPUnit command outcome** (`MUST.`; release:0.7.1, base): The canonical `test` command runs the complete configured PHPUnit suite without manually supplied paths and without coverage collection by default; coverage is a separate explicit command or option.
- **QA-004 — Static-analysis command outcome** (`MUST.`; release:0.7.1, base): The canonical analysis command covers production, configuration, and maintained unit-test roots and meets PHPStan level 5 minimum; stricter project profiles are permitted.
- **QA-005 — PHP CS Fixer ownership** (`MUST.`; release:0.7.1, base): PHP CS Fixer owns automatic PHP formatting and its mutating and non-mutating commands remain distinct.
- **QA-006 — Complementary PHPCS boundary** (`MUST NOT overlap or auto-format.`; release:0.7.1, profile:component-library): PHPCS is an optional complementary diagnostic capability; it may not overlap PHP CS Fixer ownership and PHPCBF is not an approved formatter.
- **QA-007 — Risky fixer approval** (`MUST.`; release:0.7.1, base): Keep risky PHP CS Fixer rules disabled by default; enable an individual risky rule only after a deliberate semantic review and regression coverage for affected behaviour.
- **QA-008 — Complete QA gate** (`MUST for the complete gate.`; release:0.7.1, base): Deterministic merge-request QA includes governed Composer metadata validation, locked platform requirement checks, unit tests, static analysis, coding-style checks, PHP syntax, and trusted whitespace-diff validation. Local whitespace validation checks staged and unstaged diffs; GitLab merge-request validation checks the committed diff-base-to-commit range and fails closed when that range is unavailable. Network-backed dependency audit is advisory, scheduled, default-branch, or separately invoked and is not a blocking reusable merge-request aggregate dependency. Tag-based sources require strict Composer validation without warnings.
- **QA-010 — Supported runtime wrapper** (`MUST where a wrapper is supplied.`; release:0.7.1, profile:component-library): Repository wrappers run PHP and Composer validation in the project's supported container runtime, preserve the invoking user's file ownership, remove the one-shot container, and forward arguments and exit status.
- **QA-011 — Wrapper delegates to canonical scripts** (`SHOULD.`; release:0.7.1, profile:component-library): A repository QA wrapper delegates to the canonical Composer QA command rather than duplicating its test, analysis, and style sequence.
- **QA-012 — Provider-neutral CI requirements** (`MUST.`; release:0.7.1, base): Every project contains or inherits the minimum GitLab validation pipeline. Other CI-provider configurations are unsupported.
- **QA-013 — Reproducible dependency installation** (`MUST.`; release:0.7.1, profile:component-library): Lock-required projects use non-interactive Composer installation; no-lock projects use an explicit dependency-resolution strategy and compatibility testing.
- **QA-014 — Language and tool compatibility profiles** (`MUST define a coherent profile.`; release:0.7.1, base): Version formatter, analyser, test runner, and complementary checks as one supported compatibility profile tied to the project's declared PHP baseline; do not mistake version drift for a semantic standards exception.
- **QA-015 — Shareable config and local overrides** (`MUST document deviations.`; release:0.7.1, base): Central configuration profiles own defaults; project-local deviations require an explicit path, compatibility, or capability reason.
- **QA-017 — Tooling changes are focused changes** (`MUST.`; release:0.7.1, base): A merge-request changeset touching registered quality-tool dependencies, configuration, commands, projections, or CI jobs must declare `type: tooling`, the shared or project owner, affected tools and gates, mutation classification, and validation commands. It may include required fixtures, tests, and documentation but no unrelated production or domain changes. A tool must not execute in QA until it is registered with ownership and non-mutating or fixer classification.
- **QA-019 — Lockfile policy by project type** (`MUST follow the selected project-type policy.`; release:0.7.1, base): Each project type declares whether it tracks a refreshed lock or follows a documented compatibility-resolution policy.
- **TEST-001 — Useful coverage for meaningful change** (`SHOULD include useful coverage; MUST NOT create metric-only tests.`; release:0.7.1, base): Every new or changed public behaviour, branch, exception path, state transition, factory decision, and bug contract must map to at least one automated test. Every new test must map to a behaviour, regression, compatibility contract, or accepted characterization identifier rather than a coverage target. Documentation, metadata, generated projections, and proven behaviour-preserving refactors may use a closed no-behaviour-change classification.
- **TEST-002 — Valuable unit-test targets** (`SHOULD.`; release:0.7.1, base): A production type requires focused unit coverage when it has a declared domain, service, value, factory, listener, or handler role or contains a branch, explicit failure, or state transition. Pure aliases, marker types, and branch-free wiring are exempt unless a registration contract explicitly requires a test. Cyclomatic complexity alone must not determine the test obligation.
- **TEST-003 — Test ownership** (`MUST.`; release:0.7.1, base): Test ownership derives from the production source root: reusable-package source belongs to that package, `modules/<ModuleName>` source belongs to that module, and root application source belongs to the application. A test's declared production subject must have the same owner as its test root. Reusable packages must not import or test consumer-owned production classes; cross-owner compatibility tests require a governed integration contract.
- **TEST-008 — Complete PHPUnit distribution configuration** (`MUST.`; release:0.7.1, base): A PHP project has a complete generated unit PHPUnit configuration whose paths match its profile and whose canonical `composer test` command runs unit tests only; no retained integration configuration or command is generated.
- **TEST-010 — No real database in unit tests** (`MUST NOT.`; release:0.7.1, base): Unit tests must not use real database connections or require database or entity-manager bootstrapping.
- **TEST-014 — Mockery as the PHP test-double library** (`MUST.`; release:0.7.1, base): Use Mockery for PHP mocks, stubs, and test doubles.
- **TEST-016 — No project-owned base test case** (`MUST extend MockeryTestCase directly / MUST NOT own a base test class.`; release:0.7.1, base): A project, application, module, or service package must not declare or use a project-owned base test class. Every unit-test class must directly extend `Mockery\Adapter\Phpunit\MockeryTestCase`; directly extending `PHPUnit\Framework\TestCase` or extending an intermediate local test base is prohibited. Shared assertions, fixtures, lifecycle logic, and convenience helpers must not be introduced through project-owned test inheritance.
- **TEST-017 — Collaborator-double boundary** (`SHOULD.`; release:0.7.1, base): Every unit test must declare its subject. Other service dependencies are collaborators. Repository, external-client, bus, factory, clock, filesystem, process, network, and equivalent effect-boundary collaborators must use mocks, stubs, or fakes. Declared value objects, enums, DTOs, and readonly data objects must use real instances. The subject itself must not be mocked, and the activated test-double capability determines the applicable mock marker interface.
- **TEST-018 — Test method names and coverage metadata** (`MUST.`; release:0.7.1, base): Test method names begin with `test`, and every test class or file declares at least one coverage target using an attribute where supported or an annotation where required for compatibility.
- **TEST-019 — Public observable behaviour** (`MUST / MUST NOT.`; release:0.7.1, base): Every unit-test class must declare one production subject through supported coverage metadata and invoke only its public API. Assertions may inspect returned values, public query state, declared exceptions, or collaborator-visible effects. Reflection access, private invocation, source-text reads, private-helper ordering, and literal layout or configuration assertions are prohibited. Generator acceptance and repository-artifact validation may inspect files only through separately activated non-unit contracts where the artifact is the public result.
- **TEST-020 — Arrange, Act, Assert structure** (`SHOULD.`; release:0.7.1, base): In a unit test, the act is the final public invocation of the declared subject before assertions or the invocation expected to throw. Earlier subject calls may arrange prerequisite state, but no subject invocation may occur after the act. Assertions must concern the act's result, exception, public state, or declared collaborator effects. Each non-empty Arrange, Act, and Assert region must be contiguous and separated by one blank line; PHPUnit expected-exception configuration belongs to Arrange and satisfies the assertion requirement.
- **TEST-021 — Descriptive and independent tests** (`MUST be order-independent; SHOULD use descriptive names.`; release:0.7.1, base): A unit-test method name must begin with `test` and contain at least an action and observable outcome, tokenized from snake case or CamelCase; an optional condition may follow. Acceptance validation must run the unit suite in random order with at least two recorded seeds. Tests must not depend on prior tests or mutate shared static or global state without restoring it within their own lifecycle.
- **TEST-022 — PHPUnit assertion style** (`MUST.`; release:0.7.1, base): Invoke PHPUnit assertions through the test instance, for example `$this->assertTrue()`, rather than statically through `self`.
- **TEST-023 — Typed test-class state** (`SHOULD.`; release:0.7.1, base): Every test-class property must have the narrowest native type supported by all assignments; `mixed` and `object` are prohibited when analysis infers a narrower type. A stored mocked dependency must use the production contract intersected with the active mock marker, such as `FooInterface&MockInterface`. A subject property must use its concrete or production-contract type without a mock intersection.
- **TEST-024 — Test setup structure** (`SHOULD with explicit alternatives.`; release:0.7.1, base): When at least two tests use identical dependency and subject construction, `setUp()` must be the first concrete method and own that shared setup. One-off construction must remain test-local. A `createSubject()` helper is permitted when at least two tests vary constructor inputs; it must return only the subject, accept only the varying inputs, and contain no assertions or behaviour-specific effects.
- **TEST-025 — No uncontrolled external effects** (`MUST NOT.`; release:0.7.1, base): Unit tests must not make real network or external API calls, send email, run workers or queue consumers, invoke scheduled jobs, or execute destructive commands.
- **TEST-026 — Filesystem and process effects** (`SHOULD NOT; MUST clean up.`; release:0.7.1, base): Avoid real filesystem and process calls in unit tests unless the subject is the corresponding abstraction; use safe temporary paths and guaranteed cleanup when real temporary resources are necessary.
- **TEST-027 — Deterministic time** (`SHOULD.`; release:0.7.1, base): A unit test must not call `sleep()`, `usleep()`, or an equivalent wait and must not assert elapsed wall-clock tolerances. Production behaviour using current time in a result, branch, state transition, or collaborator interaction must receive an injected clock or time provider. Only a designated clock adapter may call native wall-clock APIs, and tests must use fixed or fake time. Benchmarks and runtime smoke checks require separate non-unit capabilities.
- **TEST-028 — Test-code standards** (`MUST.`; release:0.7.1, base): Test code follows the same coding standard and static-analysis expectations as production code; any test-only exception must be narrow, explicitly configured, and documented.
- **TEST-029 — Tests in static analysis** (`MUST include tests; MUST NOT broadly weaken analysis.`; release:0.7.1, base): Supported unit-test roots are first-class PHPStan inputs; retired integration roots must not enter analysis through a compatibility path. Do not weaken production analysis to hide test-only findings, and prefer extensions, precise types, or narrow justified exclusions over broad ignores.
- **TEST-034 — Reusable-package unit-only boundary** (`MUST contain unit tests only; MUST NOT add integration infrastructure.`; release:0.7.1, profile:component-library): Reusable ARP modules and standalone component libraries contain unit tests only; they do not own application integration suites or infrastructure.
- **TEST-035 — Reusable-package integration-effect prohibition** (`MUST NOT perform integration effects.`; release:0.7.1, profile:component-library): Tests in reusable modules and component libraries must not use real HTTP, network, filesystem, process, database, queue, worker, external-service, framework-boot, complete-container, or application-boot effects; side-effecting collaborators remain doubled at the unit boundary.
- **TEST-036 — No reusable-module bootstrap verification** (`MUST NOT use integration boot as module verification.`; release:0.7.1, profile:component-library): Do not bootstrap a framework module manager, complete dependency container, or application merely to verify that a reusable module loads or is wired; invoke the owned module, factory, configurator, or service directly through focused unit tests and use static package validation for structure.
- **TEST-038 — Legacy integration roots are unsupported** (`MUST remove; MUST NOT relocate into active tool roots.`; release:0.7.1, base): Legacy integration roots must be removed from the consumer manifest and generated tool scope; they must not be relocated into unit, analysis, style, or syntax roots through a compatibility path.
- **TEST-039 — Application integration command retirement** (`MUST remove retired command and configuration.`; release:0.7.1, base): `composer test` runs unit tests only. `composer test-integration` and a separate centrally generated integration PHPUnit configuration are retired and must be removed during migration.
- **TEST-040 — No reusable integration QA ownership** (`MUST remain outside reusable QA.`; release:0.7.1, base): Reusable application QA contains no retained-integration plan entry, GitLab job, result, timeout, or aggregate dependency; transitional heavyweight checks remain explicitly consumer-owned outside the reusable aggregate.
- **TEST-043 — Generated code remains integration-free by default** (`MUST NOT generate integration infrastructure implicitly.`; release:0.7.1, base): Skeletons, generators, and AI-generated changes must not introduce integration tests, integration roots, framework bootstrapping, infrastructure dependencies, or integration commands.
- **TEST-044 — General integration framework remains deferred** (`MUST NOT introduce the deferred framework implicitly.`; release:0.7.1, base): The shared standards provide no retained-suite or general integration-testing framework; do not introduce a replacement capability, dependency stack, or application integration baseline until a separate central standards decision accepts it.
- **QA-020 — Environment-free consumer contract** (`MUST reject and redact.`; release:0.7.1, base): Consumer manifests and generated projections must not carry application/runtime environment values, environment-file carriers, variable-reference maps, secret-store indirection, or equivalent payload structures; rejection diagnostics identify only the structural path and migration action.
- **QA-021 — Validation commands are not runtime-value carriers** (`MUST reject assignment carriers.`; release:0.7.1, base): Manifest command argument lists must reject standalone `NAME=value` runtime assignments while continuing to permit ordinary CLI options containing `=` and command-owned application-smoke wrappers.
- **QA-022 — Reusable merge-request core has no database execution** (`MUST NOT provision database execution.`; release:0.7.1, base): The reusable merge-request core must not select an executable `database` capability or generate a database execution environment, service, initialization variable, readiness adapter, command group, job, or aggregate dependency; static Doctrine tooling and migration rules do not imply live schema validation.
- **QA-023 — Hermetic smoke and advisory audit boundary** (`MUST preserve deterministic merge-request semantics.`; release:0.7.1, base): Application smoke remains a separately visible command-owned capability with bounded synthetic inputs and no live infrastructure calls. Network-backed dependency audit remains explicit but outside generated blocking merge-request QA and its aggregate.

## Development workflows

### New code

Read the resolved guidance before design or generation. Apply every relevant rule and the protected project-local
requirements to the requested scope. Do not invent capabilities, architecture, or behaviour that the request and
selected composition do not require.

### Existing-code adoption

Existing-code adoption is an AI-assisted conformance and migration workflow, not a compliance certificate.

1. Refresh the selected standards release and projections, then read this complete document.
2. Agree one explicit assessment boundary: named paths, or named rule IDs or rule families. Do not expand it
   implicitly.
3. Perform assessment read-only. Do not edit files or run mutating commands. Report each finding with its stable rule
   ID, location and concrete observation, then classify it as `consistency`, `behaviour`, or `ambiguous`. State the
   proposed correction or the decision required; do not claim deterministic compliance.
4. Pause for review. Apply only findings the user explicitly accepts, in small reviewable groups. Behaviour changes
   and ambiguous findings always require an explicit decision before editing.
5. After each accepted correction group, inspect the diff and run
   `vendor/bin/arp-standards qa --manifest=.arp/standards.json`. Report native failures without translating or hiding
   them, and do not present the group as complete until its deterministic QA passes.

## Canonical commands

- `vendor/bin/arp-standards check` verifies the effective standards projections.
- `vendor/bin/arp-standards preview` shows the proposed projection changes without writing files.
- `vendor/bin/arp-standards update` applies central projection changes while preserving the project-local section below.
- `vendor/bin/arp-standards style check` validates the complete style policy without changing files.
- `vendor/bin/arp-standards style fix` applies every available safe automatic style fix, then reports unresolved rules.
- `vendor/bin/arp-standards php-syntax` validates every PHP file in the manifest-selected roots.
- `vendor/bin/arp-standards qa` runs the complete central deterministic QA allowlist without changing files.

Occasional project-specific deterministic checks may use `.arp/standards.json#validation.custom_controls`. Each
control is one non-mutating direct argument vector with a repository-relative working directory and bounded timeout.
It runs automatically at the end of the same blocking local/CI aggregate and must preserve its native diagnostics.
Prefer PHPStan, PHP-CS-Fixer, or PHPUnit extension points when one of those established tools fits the requirement.

The central package owns shared rule meaning and generated projections. Project-owned API, domain, operational,
deployment, and compatibility requirements remain in the protected project-local section.
<!-- ARP-STANDARDS:END -->

<!-- ARP-PROJECT-LOCAL:BEGIN -->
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
- Event-name matching is exact. Do not change it to inheritance or interface matching without explicit approval.
- `NamedEvent` and `EventNameAwareInterface` support string event names.
- Provider reads currently create missing listener collections.
- Listeners added during dispatch do not affect the active dispatch, but may affect later dispatches.
- `Parameters` is string-keyed. Invalid keys should fail with a clear exception.
- `ImmutableParameters` setter/remover methods intentionally perform no mutation.
- `AggregateListenerInterface` is public extension API for aggregates that register listeners through an
  `AddListenerAwareInterface` boundary.
- `NamedEvent::$eventName` and `ListenerProvider::$eventNameResolver` are protected extension points. Preserve their
  subclass mutability; readonly or constructor-promotion changes require explicit compatibility approval.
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
- Before finishing implementation work, run PHPUnit, PHPStan, and coding-standard checks, or report clearly why they could
  not be run.
- GitLab CI is the project CI system and delegates its PHP 8.4 validation baseline to development standards.
- `composer.lock` is committed as a reproducible development and validation artifact. It does not constrain the
  dependency graph selected by downstream consumers of this library.

## Documentation

- Document public concepts and intentional behavior when they change.
- Keep README guidance focused on standalone component-library usage.
<!-- ARP-PROJECT-LOCAL:END -->
