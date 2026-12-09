# Tasks: Webware-Tools Alignment

**Input**: [spec.md](./spec.md), [plan.md](./plan.md)

Each copy task names the preset `artifacts/` file it copies. Package parameters are in the spec.

## Phase 1: composer.json

- [X] T001 Raise `require-dev` to `webware/webware-tools ^2.1`. Add `infection/infection ^0.35.0`, `phpbench/phpbench ^1.7` and `roave/security-advisories`. Keep `php ^8.6`, platform `8.6.0`. `roave/backward-compatibility-check` is left out: every release requires PHP `~8.4 || ~8.5`, so it cannot install on 8.6. Add it when a release supports 8.6
- [ ] T002 Add scripts `test-coverage` and `mutation-test`, and make `test-all` run `test`, `test-integration` and `mutation-test`
- [ ] T003 Run `composer update` and commit `composer.lock`

## Phase 2: Config files

- [ ] T004 [P] Copy `infection.json5.dist`, `codecov.yml`, `renovate.json`, `phpbench.json.dist`
- [ ] T005 [P] Copy `editorconfig.txt` to `.editorconfig`, `gitignore.txt` to `.gitignore`, `bin/mago.bat` verbatim (tracked, non-executable)
- [ ] T006 [P] Create `.github/copilot-instructions.md` from the artifact with `{{PACKAGE_TITLE}}` set
- [ ] T007 [P] Create empty `lint-baseline.toml` and `analysis-baseline.toml`
- [ ] T008 Update `webware-ci.json` with the remaining keys from the spec, keeping `php_versions` and `composer_options`
- [ ] T009 Add the badge block from `readme-badges.md` to `README.md`

## Phase 3: Container

- [ ] T010 Copy `Dockerfile`, set only the `BASE_IMAGE` and `REQUIRED_EXTENSIONS` defaults, keep the version marker in sync
- [ ] T011 Copy `compose.yml` with the same two build args and no `name:` key
- [ ] T012 [P] Copy `.dockerignore` and `devcontainer.json` to `.devcontainer/devcontainer.json`
- [ ] T013 Verify in `wslc`: build the image, run `composer install`, `composer test`, and `mago format --check`, and confirm
  `XDEBUG_MODE=coverage composer test-coverage` produces coverage

## Phase 4: Integration workflow

- [ ] T014 Create `.github/workflows/integration.yml` per spec FR-009 (container `BASE_IMAGE`, pinned action refs,
  least-privilege `permissions`, extension assertion, `composer test-integration`)

## Phase 5: Scaffolding and verification

- [ ] T015 Add one unit test and one integration test, each with coverage metadata
- [ ] T016 Run the Mago format, lint, analyze and guard pass and fix findings. Never baseline a guard finding
- [ ] T017 Run `composer test-all` and `composer test-coverage` in the container
- [ ] T018 `git ls-files --error-unmatch bin/mago.bat` succeeds, `git ls-files --eol` shows no CRLF, no non-ASCII dashes in added lines
- [ ] T019 Open the PR with `gh pr create`, confirm the required workflow and the integration workflow are green

## Dependencies

T001 to T003 first. T010 and T011 before T013. T014 after T010. T015 before T016 and T017. T018 and T019 last.
