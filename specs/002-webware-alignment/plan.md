# Implementation Plan: Webware-Tools Alignment

**Spec**: [spec.md](./spec.md)

## Summary

Copy the `webware-alignment` preset artifacts into `webware-async` (preset 2.1.1, `webware-tools ^2.1`), set the
package parameters from the spec, set the TrueAsync `BASE_IMAGE` build args, and add one package workflow that runs the
integration suite in the TrueAsync image. The binding provider for tool config, CI contract and gates is
`webware-tools`. Nothing about it is restated here.

## Technical Context

- **Source of artifacts**: `webware-tools/presets/webware-alignment/artifacts/` (already installed under `.specify/presets/`)
- **Base image**: `trueasync/php-true-async:1.1.0-php8.6` (PHP 8.6.1-dev ZTS, Xdebug present, no pcov, no `pecl`, no Composer)
- **Constraints**: `Dockerfile` hardened style unchanged, `compose.yml` has no `name:`, LF line endings, ASCII only

## Phases

1. `composer.json`: `webware/webware-tools ^2.1`, add Infection, PHPBench, roave BC check and `roave/security-advisories`
   at the preset's constraints, add the `test-coverage` and `mutation-test` scripts and the `test-all` alias, then `composer update`.
2. Root config copied from artifacts: `infection.json5.dist`, `codecov.yml`, `renovate.json`, `phpbench.json.dist`,
   `.editorconfig`, `.gitignore`, `bin/mago.bat`, `.github/copilot-instructions.md`, empty Mago baselines, README badges.
3. `webware-ci.json`: keep 8.6 and `composer_options`, add the remaining keys.
4. Container: `Dockerfile`, `compose.yml` (both with the two `BASE_IMAGE` build values), `.dockerignore`,
   `.devcontainer/devcontainer.json`. Coverage uses the image's Xdebug.
5. Integration workflow `.github/workflows/integration.yml` in the TrueAsync image.
6. Scaffolding tests (one unit, one integration) so no suite is empty, then the Mago fix pass and verification.

## Risks

- The base image has no Composer, git or unzip. The `Dockerfile` installs them, verified in the 2.1.0 release.
- The integration workflow needs `composer install` in a root container. Run it with the repository's `composer_options`
  only if the platform requirements need ignoring. In the image they are satisfied.
