# Feature Specification: Webware-Tools Alignment

**Feature Branch**: `spec/002-webware-alignment`

**Created**: 2026-12-08

**Status**: Draft

**Input**: User description: "Align webware-async's CI/CD pipeline and dev tooling with the required workflow"

## Purpose

Every Webware package runs the same CI/CD pipeline and dev tooling, owned centrally by `webinertia/.github` (the
workflow) and `webware/webware-tools` (the tool config), and varied per package through `webware-ci.json`. This spec
applies that contract to `webware-async`. The binding provider is `webware-tools` and nothing is restated here.

## Scope

**In scope:** everything the `webware-alignment` preset ships under `artifacts/`, the composer metadata and scripts, the
baselines, the minimum test scaffolding for a green pipeline, and the containerized development environment on the
TrueAsync base image.

**Out of scope:**

- PHPStan and its artifacts.
- Runtime code and its tests. Those belong to spec 001.
- Full coverage. Scaffolding only.

## Package Parameters

| Parameter | webware-async value |
|---|---|
| `php_versions` | `["8.6"]` (the package is `^8.6` only, constitution departure) |
| `require.php` | `^8.6` (already present) |
| `config.platform.php` | `8.6.0` (already present) |
| `run_integration` | `false` for now. See Open Questions |
| `integration_php_version` | empty |
| `enable_codecov` | `true` |
| `enable_infection` | `true` |
| `coverage_php_version` | `8.6` |
| `min_msi` / `min_covered_msi` | `95` / `95` |
| DB container (`db_image`) | omitted, the package needs no database |
| Integration container | the TrueAsync image, run by the package's own integration workflow |
| Tooling `PHP_VERSION` (Docker) | `8.6.0`, unused when `BASE_IMAGE` is set |
| `BASE_IMAGE` | `trueasync/php-true-async:1.1.0-php8.6` |
| `REQUIRED_EXTENSIONS` | `intl pcntl zip true_async true_async_server` |
| Tooling Mago version (Docker) | derived from the central `mago.toml` pin via `composer.lock` |
| Test autoload namespaces | `WebwareTest\Async\` to `test/unit/`, `WebwareTestIntegration\Async\` to `test/integration/` (already present) |

## Current state

Already in place: `mago.toml` (extends the central file), `phpunit.xml.dist`, `webware-ci.json` (8.6 only, platform
extensions ignored), `markdownlint-cli2.jsonc`, `.gitattributes`, `.gitignore`, `composer.json` with `test`,
`test-integration` and `test-all` scripts. The existing `require-dev` pins `webware/webware-tools ^2.0`.

Missing: `Dockerfile`, `compose.yml`, `.dockerignore`, `.devcontainer/devcontainer.json`, `.editorconfig`,
`bin/mago.bat`, `infection.json5.dist`, `codecov.yml`, `renovate.json`, `phpbench.json.dist`, Mago baselines,
`.github/copilot-instructions.md`, README badges, the `test-coverage` and `mutation-test` scripts, and the
`webware-tools ^2.1` floor, and the integration workflow.

## User Scenarios & Testing

### User Story 1 - Maintainer opens a PR and gets a full pipeline (Priority: P1)

A PR against `1.0.x` runs Mago, the test matrix, Codecov and mutation testing, and all pass on a clean change.

**Independent Test**: open a PR touching `src/`. All jobs are scheduled and pass.

### User Story 2 - Contributor works in the TrueAsync container (Priority: P2)

A contributor builds the `tooling` service on the TrueAsync base and runs `composer test` and the Mago gates with no
native PHP toolchain. Docker Compose and `wslc` users both succeed (spec 001 FR-017..FR-020).

**Independent Test**: `docker compose up -d` then `docker compose exec tooling composer test`, and the `wslc run`
equivalent, both exit 0.

## Requirements

### Functional Requirements

The preset's FR-001 to FR-019 apply as written, with these package decisions:

- **FR-001**: `webware-ci.json` keeps `php_versions: ["8.6"]` and the `composer_options` that ignore the two extension
  platform requirements, and gains the remaining keys from the Package Parameters table.
- **FR-002**: `require-dev` moves to `webware/webware-tools ^2.1`, the first release with `BASE_IMAGE`.
- **FR-003**: The `Dockerfile` is copied unmodified from the artifact except for the `BASE_IMAGE` and
  `REQUIRED_EXTENSIONS` default values. The hardened style is binding and the preset version marker stays in sync.
- **FR-004**: `compose.yml` sets the same two build args. It has no top-level `name:` key.
- **FR-005**: `.devcontainer/devcontainer.json` is added as the thin wrapper over `compose.yml`. Whether it restores
  hot reload for Windows-side saves is not claimed here (spec 001 T002b).
- **FR-006**: Coverage in the container comes from the Xdebug the TrueAsync image already ships (`XDEBUG_MODE=coverage`). The `Dockerfile` already skips its own Xdebug install and pcov on a base that has it.
- **FR-007**: Baselines start empty. `test/unit` and `test/integration` each hold at least one test so the suites are
  not empty.
- **FR-009**: `.github/workflows/integration.yml` runs on pull requests and pushes to the `X.Y.x` branches, in a job whose container is `BASE_IMAGE` (the same pinned tag as the `Dockerfile`). It installs Composer dependencies, asserts both extensions are loaded, and runs `composer test-integration`. It does not duplicate any job of the required workflow, and it follows the hardened style of the other workflows (pinned action refs, least-privilege `permissions`).
- **FR-008**: The preset's FR-014 (ignore `/.specify/` and `/specs/`) is NOT applied. Spec 001 is tracked on `1.0.x`,
  and the preset's own `gitignore.txt` artifact tracks `.specify/`. `.gitignore` is copied from the artifact.

### Key Entities

- **`webware-ci.json`**, **Required workflow**, **Baselines**: as defined by the preset.
- **`tooling` service**: the persistent container built from the TrueAsync base image.

## Success Criteria

- **SC-001**: All CI jobs green on `1.0.x`: Mago, test matrix, Codecov, mutation testing.
- **SC-002**: `mago format --check`, `mago lint`, `mago analyze`, `mago guard` report zero unbaselined issues.
- **SC-003**: Infection MSI and covered MSI are at or above 95 once code exists. With no `src/` code yet the job has
  nothing to score and this is verified when spec 001 lands code.
- **SC-004**: `docker compose exec tooling composer test` and the `wslc` equivalent succeed on the TrueAsync base.
- **SC-005**: The package integration workflow runs on a PR and passes on the TrueAsync image.

## Open Questions

- **Integration in CI**: resolved. The central workflow cannot change, and its stock PHP lacks the TrueAsync extensions, so `run_integration` stays `false`. The package adds its own workflow, `.github/workflows/integration.yml`, that runs the `integration test` suite inside the `BASE_IMAGE` image (see FR-009). The preset's no-wrapper rule covers the required workflow only and does not forbid a separate package workflow.
- **Test job without the extensions**: the matrix legs install with the platform requirements ignored, so unit tests
  must not load the extension. Spec 001 T008 already keeps validation extension-free.

## Assumptions

- The required workflow keeps its documented `webware-ci.json` keys.
- Test scaffolding, not full coverage, is sufficient for alignment.
