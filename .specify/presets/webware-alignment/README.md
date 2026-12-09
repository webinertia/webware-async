# Webware Tools Alignment: Spec Kit Preset

Spec Kit preset for aligning a Webware package's CI/CD pipeline and dev tooling with the
organization's required CI workflow.

## What it provides

Four template overrides for Spec Kit:

| Template | Content |
|---|---|
| `spec-template` | Alignment spec skeleton: purpose, scope, Package Parameters table, functional requirements, success criteria |
| `plan-template` | Plan prefilled with the required-workflow contract (`webware-ci.json` keys, jobs, consumer obligations) and 6 implementation phases |
| `tasks-template` | Task list T001 - T027: composer, phpunit, mago, infection/codecov/renovate/phpbench, `webware-ci.json`, README badges, containerized dev environment |
| `constitution-template` | Webware constitution: CI alignment, PHPUnit 13 strict mode, Mago gates, PHP compatibility, naming |

## Reference artifacts (`artifacts/`)

The preset also ships ready-to-copy reference artifacts so alignment never depends on
inspecting another package:

| Artifact | Consumer destination |
|---|---|
| `phpunit.xml.dist` | `phpunit.xml.dist` |
| `mago.toml` | `mago.toml` |
| `infection.json5.dist` | `infection.json5.dist` |
| `codecov.yml` | `codecov.yml` |
| `renovate.json` | `renovate.json` |
| `phpbench.json.dist` | `phpbench.json.dist` |
| `markdownlint-cli2.jsonc` | `markdownlint-cli2.jsonc` (copy verbatim - the `markdown` job reads it by that name) |
| `webware-ci.json` | `webware-ci.json` in the repository root, beside `mago.toml` (replace `{{PLACEHOLDER}}`s with Package Parameters) |
| `copilot-instructions.md` | `.github/copilot-instructions.md` (replace `{{PACKAGE_TITLE}}`) |
| `gitattributes.txt` | merge into `.gitattributes` |
| `editorconfig.txt` | `.editorconfig` (copy verbatim - `charset = utf-8` keeps editors from rewriting multi-byte characters through a non-UTF-8 code page) |
| `gitignore.txt` | `.gitignore` (copy verbatim) |
| `bin/mago.bat` | `bin/mago.bat` (copy verbatim, commit non-executable - the Windows shim Infection needs to run Mago; see issue 59) |
| `readme-badges.md` | badge block in `README.md` (replace `{{PACKAGE_NAME}}`, `{{ORG}}`, `{{REPO}}`, `{{DEFAULT_BRANCH}}`) |
| `Dockerfile` | `Dockerfile` (PHP + Composer + Mago + Xdebug dev image) |
| `compose.yml` | `compose.yml` (persistent, interactive `tooling` service - the source of truth) |
| `.dockerignore` | `.dockerignore` (exclude `vendor/`, `.git/`, `.devcontainer/`, caches from build context) |
| `devcontainer.json` | `.devcontainer/devcontainer.json` (thin VS Code wrapper around `compose.yml`) |

Each task names the `artifacts/` file it copies.

`webware-ci.json` is read at run time by the required workflow, which is bound to every repository
by the organization ruleset - there is no per-package wrapper workflow and no workflow ref to bump.
GitHub invokes the required workflow directly, so it cannot receive `with:` inputs; this file is how
a package varies its pipeline.

It is a template: `{{PHP_VERSIONS}}` is replaced by a JSON array (e.g. `["8.4", "8.5", "8.6"]`), the
boolean placeholders are unquoted, and the rest are quoted strings. `integration_php_version` may be
left empty, which runs the integration suite on every matrix leg. Packages whose tests need a
database add the `db_*` keys:

```json
"db_image": "mysql:9.7",
"db_port": "3306",
"db_env_json": {"MYSQL_ROOT_HOST": "%", "MYSQL_DATABASE": "webware", "MYSQL_USER": "webware", "MYSQL_PASSWORD": "webware", "MYSQL_ALLOW_EMPTY_PASSWORD": "true"},
"db_health_cmd": "mysqladmin ping -h127.0.0.1 --silent",
"test_env_json": {"TESTS_ADAPTER_MYSQL_HOSTNAME": "127.0.0.1"}
```

The Package Parameters table in the generated spec is empty by design. Fill in package-specific
values before planning, reading the package's `composer.json` and `mago.toml` for the values it
already carries.

### Markdown lint scope

`artifacts/markdownlint-cli2.jsonc` lints every `**/*.md` file except these paths:

- `vendor/**` and `node_modules/**`, which are not the package's own content.
- `.github/**`, which is agent configuration. `copilot-instructions.md` is generated from this
  preset's own artifact, and `skills/` plus `instructions/` are maintained by the agent tooling.
  None of it is published documentation.
- `.specify/**`, which is spec-kit managed. Anything fixed there is overwritten the next time
  spec-kit regenerates the tree, so the finding cannot be acted on.
- `specs/**`, which holds spec-kit feature specs. Those stay in the repository as working
  artifacts that drive implementation, not as published documentation.
- `plan/**`, which holds working plans and session handoffs that are never published.
- `LICENSE.md` and `COPYRIGHT.md`, which start with prose by convention and are not documentation.

Disabling rules wholesale was considered and rejected in favour of excluding paths. The full
default rule set stays on, so a finding means the package's own documentation is inconsistent.

Five adjustments exist, each chosen because it changes no rendered output:

| Setting | Why |
|---|---|
| `MD013` off | Line wrapping and table padding produce identical HTML |
| `MD060` off | Alignment padding, same reasoning |
| `MD024` `siblings_only: true` | Repeating a heading such as "Parameters" under different parents is normal structure. Same-parent repeats still fail |
| `MD025` `front_matter_title: ""` | A YAML `title:` is metadata, not a heading. Without this, a document that carries both it and its own H1 reports two top-level headings |
| `MD033` allows `details` and `summary` | Disclosure blocks are authored deliberately, and the docs renderer permits raw HTML |

### Infection thread cap

`artifacts/infection.json5.dist` pins `threads` to `4` rather than `"max"`:

- `"max"` resolves to the number of logical processors. A developer machine commonly has 16
  logical processors across 8 physical cores, so `"max"` means 16 concurrent threads.
- Because the preset sets `staticAnalysisTool: "mago"`, Infection spawns one `mago analyze`
  subprocess per mutant. At `"max"` that is 16 concurrent Mago processes contending for 8
  physical cores, which saturates the host for tens of minutes and makes the machine unusable
  for anything else.
- A cap of 4 matches the vCPU count of the GitHub-hosted `ubuntu-latest` runner, so local and CI
  runs behave identically instead of diverging in both speed and resource shape.
- `webware-acl` and `webware-migration` already use 4, so this makes the fleet uniform.

## Install

Requirements: `specify` CLI (`spec-kit` ≥ 0.16.0) and an initialized Spec Kit project
(`specify init`).

Local development (unreleased):

```bash
specify preset add --dev /path/to/webware-tools/presets/webware-alignment
```

From an installed dependency (the preset ships inside the package):

```bash
specify preset add --dev vendor/webware/webware-tools/presets/webware-alignment
```

From a release archive (substitute the tag - webware-tools tags carry no `v` prefix):

```bash
specify preset add --from https://github.com/webinertia/webware-tools/archive/refs/tags/<tag>.zip
```

From the catalog (once submitted):

```bash
specify preset add webware-alignment
```

Verify resolution:

```bash
specify preset resolve spec-template
specify preset list
```

Remove after testing:

```bash
specify preset remove webware-alignment
```

## Usage workflow

1. `specify init --here --force --integration copilot` (or your agent) in the target package.
2. Install this preset (one of the commands above).
3. `/speckit-specify "Align CI/CD and tooling with webware-tools"` - template is prefilled;
   fill the Package Parameters table with the package's values.
4. `/speckit-plan` - produces the artifact-by-artifact plan with the package's inputs.
5. `/speckit-tasks` - produces T001 - T027.
6. `/speckit-implement` - creates `webware-ci.json`, `phpunit.xml.dist`, `mago.toml`
   (extends `vendor/webware/webware-tools/mago.toml`), baselines, `infection.json5.dist`,
   `codecov.yml`, `renovate.json`, `phpbench.json.dist`, `Dockerfile`, `compose.yml`,
   `.dockerignore`, `.devcontainer/devcontainer.json`, composer changes + lock,
   `.github/copilot-instructions.md`, and README badges - all copied from the preset's
   `artifacts/` directory.

## Containerized development environment

The preset ships a self-contained, persistent development environment (`Dockerfile` +
`compose.yml`) so no native PHP toolchain is needed on the host. Works identically on Windows,
WSL, Linux, and macOS. `compose.yml` is the single source of truth; the VS Code Dev Container
(`.devcontainer/devcontainer.json`) is a thin wrapper over it, so plain Compose users are never
orphaned.

With VS Code, open the folder and **"Reopen in Container"**. Without VS Code (or from any
terminal):

```bash
docker compose up -d                 # build (first run) and start the persistent container
docker compose exec tooling bash     # attach an interactive shell
docker compose exec tooling composer install
docker compose exec tooling composer test
docker compose exec tooling composer test-coverage
docker compose exec tooling composer test-integration
docker compose exec tooling composer mutation-test
docker compose exec tooling mago format --check
docker compose exec tooling mago lint
docker compose exec tooling mago analyze
docker compose exec tooling mago guard
docker compose down                  # stop it
```

### Container lifecycle

The `tooling` service runs `command: sleep infinity`, so the container never exits on its own. It
idles at a few MiB, but it stays up until something stops it.

- Run `docker compose down` when you are finished with container work. Do not leave the container
  running.
- Never remove volumes as part of routine container hygiene. Do not run `docker compose down -v`,
  `docker volume prune`, or `docker system prune --volumes`. Volumes are handled case by case by
  the operator.

  This host carries 126 volumes. Named volumes are the ones that matter: the ten database data
  volumes (`webware_mysql-data`, `webware-acl_mysql-data`, `webware-core_mysql-data`,
  `webware-core_pgsql-data`, `webware-log_mysql-data`, `webware-usermanager_mysql-data`,
  `ims_mysql_data`, `message_bus_test_mysql_data`, `messagebus_event_test_mysql_data`,
  `mysql8-prepared-statements-ddl-support_mysql-data`) and the docker-in-docker `var-lib` volume
  are all named. Anonymous hash-named volumes are not expected to hold anything worth keeping.

  Lower risk is not authorization. Do not remove anonymous volumes either. Volume cleanup is the
  operator's decision, made case by case, and an agent reports rather than reclaims. If disk usage
  looks wrong, report what you see and do not reclaim space on your own initiative.
- For a one-off command, prefer `docker compose run --rm tooling <cmd>` over `up -d` followed by
  `exec`, so nothing persists.
- If a bare `docker run` is unavoidable, pass `--rm`.
- `compose.yml` deliberately has no top-level `name:` key. Do not add one. Compose deriving the
  project name from the directory is what keeps separate checkouts on separate containers. A
  hardcoded `name:` makes every checkout of a branch share one project and collide over one
  container.

`vendor/` is the host's own copy - the project is bind-mounted at `/app`, so `composer install`
inside the container writes dependencies straight into the developer's working tree on disk. The
Composer cache lives in a named volume (Linux-native I/O, fast on Windows) so downloads survive
container rebuilds; it is only a cache.
Xdebug is installed but off by default - enable step debugging with `XDEBUG_MODE=debug`.

The Dockerfile derives Mago's version from the central `mago.toml` `version =` pin at build
time, resolved through `composer.lock`, so there is no `MAGO_VERSION` build arg to keep in sync.
`PHP_VERSION` tracks the package's latest supported 8.6 patch release.

For packages whose tests need MySQL (e.g. anything using `php-db/phpdb-mysql`), `compose.yml`
ships an opt-in `mysql` service - uncomment the
`mysql` service and the `depends_on` block on `tooling`, then point the package's local DB config
(e.g. `config/autoload/mysql.local.php`) at host `mysql`, port `3306`, using the service's
`MYSQL_*` credentials. The service mirrors the CI `db_image` / `db_env_json` Package Parameters,
so the dev database matches CI. An optional `phpmyadmin` web UI (<http://localhost:8080>) is also
included for inspecting the database.

### Custom PHP base images

The `Dockerfile` builds on `php:${PHP_VERSION}-cli` by default, so a package that changes nothing builds
exactly as before. A package that needs a PHP build the official image does not provide sets the
`BASE_IMAGE` build argument (in `compose.yml` under `build.args`, or `--build-arg` on the command
line) and lists what that image must provide in `REQUIRED_EXTENSIONS`.

```yaml
build:
  context: .
  args:
    BASE_IMAGE: "registry.example.com/php:8.6-custom"
    REQUIRED_EXTENSIONS: "intl pcntl zip custom_extension"
```

What the `Dockerfile` does on a custom base:

- `docker-php-ext-install` and the pcov `pecl install` run only where `docker-php-ext-install` exists.
  On the official image they always run, exactly as before.
- Xdebug is installed only if the base does not already load it. A base that ships Xdebug keeps its own
  build and configuration, including `xdebug.client_host`, so set that through `XDEBUG_CONFIG` if
  step debugging is needed. Coverage then comes from Xdebug (`XDEBUG_MODE=coverage`), since pcov is not
  installed.
- The build stops with the name of the first extension in `REQUIRED_EXTENSIONS` that the image does not
  load, instead of failing later inside Composer or PHPUnit.
- Composer, Mago and the `composer.lock` derived Mago pin are handled exactly as on the official image.

Requirements for a custom base: an apt-based Linux image (the `Dockerfile` uses `apt-get`), `php` on
`PATH`, and `curl` plus `tar` (the Mago download). An image that provides none of Composer, git or unzip
is fine, because the `Dockerfile` installs them. Images that need `apk` or `dnf` are not supported.

## When to use / when not

Use for: any `webinertia` package that needs its first alignment to the organization's required
workflow.

Do not use for: feature work inside an already-aligned package, or packages outside the webware
ecosystem.
