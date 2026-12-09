# [PROJECT_NAME] Constitution

## Core Principles

### I. Webware-Tools CI Alignment

CI/CD pipeline and dev tooling follow the organization's required workflow, owned by
`webinertia/.github`. The repository provides `webware-ci.json` in its root - values only, no
workflow ref - and carries no wrapper workflow. Composer scripts `test`, `test-coverage`,
`test-integration`, and `mutation-test` exist and match
what the required workflow invokes. `composer.lock` is committed (required by the `locked` matrix
leg).

`mago.toml` extends `vendor/webware/webware-tools/mago.toml`. That inheritance is what makes the
centre authoritative, so the division of responsibility is fixed:

- **General settings and general rules are central.** The guard `mode`, rule enablement, formatter
  and analyzer flags, and any rule that applies ecosystem-wide are defined once in the centre and
  MUST NOT be defined or overridden locally. A local copy of a general rule is drift, even when its
  content is identical today.
- **Domain rules may be local.** A package MAY add structural or perimeter rules that cover its own
  domain and are not covered by the centre. Local rules are additive - they layer on top of the
  centre and can strengthen it, never weaken it, and no central rule can be disabled from the
  consumer file. The target is the smallest possible set of local rules: the consumer file shrinks
  toward the stub (`extends`, `php-version`, baseline paths, source paths) as the centre grows.

The boundary rules the centre enforces are in `vendor/webware/webware-tools/mago.toml` (Principle VIII). The procedure for dropping
local overrides is `vendor/webware/webware-tools/mago-guard-realignment.md`.

### II. PHPUnit 13 Strict Mode

- `requireCoverageMetadata="true"`: every test class declares `#[CoversClass]` for each source
  class and `#[CoversMethod]` for each method exercised.
- Mock vs stub separation: `createStub()` for value-returning test doubles; `createMock()` only
  when behavior is verified with `expects()`. Never `createMock()` without `expects()`.
- `failOnNotice="true"`, `failOnDeprecation="true"`, `failOnWarning="true"` - no loose PHPUnit
  notices in CI.

### III. Code Quality Gates

- Mago `format`, `lint`, `analyze`, `guard` run in CI; findings are fixed in source, never
  silently suppressed. Baseline entries require explicit maintainer approval per issue.
- Infection runs with Mago as `staticAnalysisTool`; `min_msi` and `min_covered_msi` are 95. That
  is the ecosystem standard, not a starting point.

### IV. PHP Compatibility

- Support current supported PHP versions only (`~8.4.1 || ~8.5.0 || ~8.6.0`); `config.platform.php` pinned
  to `8.4.99` for dependency resolution.
- No `8.6.0-dev` in `require.php`.

### V. Naming

Naming rules and where each kind of class lives are enforced by the central guard in
`vendor/webware/webware-tools/mago.toml`. That file is the binding contract and the rules are deliberately not
restated here, so the rule and its rationale cannot drift apart.

What the guard cannot check is stated here: a class or interface name that repeats its enclosing namespace with a
redundant prefix is allowed but discouraged. `Webware\Acl\AclRuleSeeds` is not a violation; `Webware\Acl\RuleSeeds` is
preferred. The prefix is redundant only where dropping it leaves a name that still says what the
type is - `AclRuleSeeds` becomes `RuleSeeds`, and the namespace already carries the `Acl`. Where
dropping it leaves no name, the repetition is not redundant and the name is correct:
`Webware\Migration\MigrationInterface` and `Webware\Migration\AbstractMigration` are both valid,
because `Interface` and `Abstract` are not names.

### VI. Cross-Platform Development Environment

- Local development tooling (Composer, PHPUnit, Mago, Infection, PHPBench, BC-check, Xdebug)
  runs inside a persistent, interactive container (`docker compose up -d` +
  `docker compose exec tooling ...`, or the VS Code Dev Container). The host is never required to
  have a native PHP toolchain; behavior is identical on Windows, WSL, Linux, and macOS.
- `compose.yml` is the single source of truth for the environment. `Dockerfile`, `.dockerignore`,
  and `.devcontainer/devcontainer.json` live alongside it; the Dev Container is a thin wrapper
  over `compose.yml`, not a parallel environment, so non-VS Code users are never orphaned.
- These files are kept in sync with the central `webware/webware-tools` preset.
- The Dockerfile derives Mago's version from the central `mago.toml` `version =` pin at build
  time (resolved through `composer.lock`); there is no `MAGO_VERSION` build arg. `PHP_VERSION`
  tracks the package's latest supported 8.6 patch release.
- A package that needs a PHP build the official image does not provide sets the `BASE_IMAGE` build
  argument and lists the extensions it requires in `REQUIRED_EXTENSIONS`. The rest of the
  `Dockerfile` is unchanged, so that argument is the only permitted difference from the preset.

### VII. Line Endings

- All text files are committed with LF line endings only. CRLF is never committed; the package
  `.gitattributes` (`* text eol=lf`) is authoritative and is not overridden.

### VIII. Boundary Rules

Boundary rules (the Http perimeter, the message bus, events and persistence) are enforced ecosystem-wide by the
central guard in `vendor/webware/webware-tools/mago.toml`. That file and its guard fixtures are the binding
contract. Nothing about the boundaries is restated here, so the rule and its rationale cannot drift apart.

A boundary rule must not block a legitimate consumer. What a rule permits is recorded with its reason in the TOML,
and a package that needs a permit asks for it there. It is never granted locally.

## Quality Gates

Every pull request passes, on all CI matrix legs:

- Mago format check, lint, analyze, guard
- Unit tests under lowest/locked/latest dependency strategies
- Integration tests when `run_integration` is set, narrowed to a single leg by
  `integration_php_version` where the suite is expensive
- Codecov upload from the canonical coverage leg (report-only)
- Infection mutation score at or above configured MSI thresholds

## Governance

- Constitution supersedes other practices; conflicts are resolved in its favor or the
  constitution is amended via PR.
- Boundary guard rules take effect the moment they land in the central `mago.toml`; the expected
  response in a consumer is to become compliant, never to disable or locally weaken the rule.
  Realignment follows `vendor/webware/webware-tools/mago-guard-realignment.md`.
- `webware-ci.json` values change only when a deliberate policy decision is recorded in a spec.
- `.github/copilot-instructions.md` carries the operational rules derived from this constitution.

**Version**: [CONSTITUTION_VERSION] | **Ratified**: [RATIFICATION_DATE] | **Last Amended**: [LAST_AMENDED_DATE]
