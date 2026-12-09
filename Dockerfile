# syntax=docker/dockerfile:1

# ---------------------------------------------------------------------------
# Webware alignment development environment image
#
# Builds a self-contained, interactive PHP development environment carrying
# the Webware toolchain: PHP CLI, Composer, Mago, and Xdebug. Developers work
# inside this container: either through the VS Code Dev Container (backed by
# compose.yml) or by `docker compose up -d` + `docker compose exec tooling`.
# The host machine (Windows, WSL, Linux, or macOS) never needs a native PHP
# toolchain.
#
# All files in this repository are committed with LF line endings (see
# .gitattributes), which keeps the container and host line endings consistent.
# ---------------------------------------------------------------------------

# PHP version to base the image on (latest 8.6 patch release). Keep in sync
# with the package's supported PHP versions and `config.platform.php`.
ARG PHP_VERSION=8.6.0

# Image the development environment is built on. The default is the official
# PHP CLI image for PHP_VERSION, so a package that does not set it builds
# exactly as before. A package that needs a PHP build the official image does
# not provide (for example one carrying extra extensions) sets BASE_IMAGE to an
# apt-based image of its own. See "Custom PHP base images" in the preset README.
ARG BASE_IMAGE=trueasync/php-true-async:1.1.0-php8.6

# Composer version (copied from the official composer image at build time).
ARG COMPOSER_VERSION=2.11.3

# Named stage so Composer can be copied from it (--from does not support
# inline variable expansion).
FROM composer:${COMPOSER_VERSION} AS composer

FROM ${BASE_IMAGE}

# PECL extension versions, pinned so a rebuild cannot silently pick up a
# different extension release.
ARG PCOV_VERSION=1.0.12
ARG XDEBUG_VERSION=3.5.3

# Extensions the base image must provide once the steps below have run. The
# build stops here, with the missing name, instead of failing later inside a
# Composer or PHPUnit run. A package on a custom base lists its own extra
# extensions, separated by spaces.
ARG REQUIRED_EXTENSIONS="intl pcntl zip true_async true_async_server"

# ---------------------------------------------------------------------------
# System packages + PHP extensions
#
# docker-php-ext-install and pecl exist only in the official PHP image. On a
# custom base the extensions come from the base image itself, so those steps
# run only where the tools exist. On the official image nothing is skipped and
# the steps run exactly as before.
# ---------------------------------------------------------------------------
RUN set -eux; \
    apt-get update; \
    apt-get install -y --no-install-recommends \
        ca-certificates \
        curl \
        git \
        libicu-dev \
        libzip-dev \
        unzip \
    ; \
    if command -v docker-php-ext-install >/dev/null 2>&1; then \
        docker-php-ext-install -j"$(nproc)" \
            intl \
            pcntl \
            zip \
        ; \
        pecl install "pcov-${PCOV_VERSION}" \
        && docker-php-ext-enable pcov \
        ; \
    fi; \
    apt-get clean; \
    rm -rf /var/lib/apt/lists/*

# ---------------------------------------------------------------------------
# Required extensions check
#
# Fails the build if the base image lacks an extension the package needs.
# ---------------------------------------------------------------------------
RUN set -eux; \
    printf '%s\n' "${REQUIRED_EXTENSIONS}" \
    | tr ' ' '\n' \
    | while read -r extension; do \
        [ -n "${extension}" ] || continue; \
        if ! php --ri "${extension}" >/dev/null 2>&1; then \
            echo "required PHP extension missing from the base image: ${extension}" >&2; \
            exit 1; \
        fi; \
    done

# ---------------------------------------------------------------------------
# Xdebug (step debugging)
# ---------------------------------------------------------------------------
# Installed but disabled by default (xdebug.mode=off) so it does not slow down
# normal Composer/PHPUnit/Mago runs. Enable it with XDEBUG_MODE=debug (see
# compose.yml) and connect the IDE to host.docker.internal.
#
# A base image that already ships Xdebug keeps its own build and configuration,
# so nothing is installed or rewritten there.
RUN set -eux; \
    if ! php --ri xdebug >/dev/null 2>&1; then \
        pecl install "xdebug-${XDEBUG_VERSION}" \
        && docker-php-ext-enable xdebug \
        ; \
        { \
            echo 'xdebug.mode=off'; \
            echo 'xdebug.start_with_request=yes'; \
            echo 'xdebug.client_host=host.docker.internal'; \
        } >> /usr/local/etc/php/conf.d/docker-php-ext-xdebug.ini; \
    fi

# ---------------------------------------------------------------------------
# Composer
# ---------------------------------------------------------------------------
COPY --from=composer /usr/bin/composer /usr/bin/composer

# ---------------------------------------------------------------------------
# Mago (statically linked Rust binary).
#
# The version is NOT pinned in this file. It is read from the `version =` pin in
# webware/webware-tools/mago.toml, resolved at the exact revision this
# repository's composer.lock requires -- so the tool inside the container always
# matches the pin the package's own config (which `extends` the centre
# mago.toml) enforces. That pin has exactly one home: webware/webware-tools.
#
# The release asset is selected for the build target architecture so the same
# Dockerfile works on x86_64 and arm64 hosts.
# ---------------------------------------------------------------------------
COPY composer.lock /tmp/composer.lock
ARG TARGETARCH
RUN set -eux; \
    case "${TARGETARCH}" in \
        amd64) MAGO_TRIPLE="x86_64-unknown-linux-gnu" ;; \
        arm64) MAGO_TRIPLE="aarch64-unknown-linux-gnu" ;; \
        *) echo "unsupported TARGETARCH: ${TARGETARCH}" >&2; exit 1 ;; \
    esac; \
    WEBWARE_TOOLS_REV="$(php -r '$lock = json_decode(file_get_contents("/tmp/composer.lock"), true, 512, JSON_THROW_ON_ERROR); foreach (array_merge($lock["packages"] ?? [], $lock["packages-dev"] ?? []) as $package) { if (($package["name"] ?? "") === "webware/webware-tools") { echo $package["source"]["reference"] ?? ""; break; } }')"; \
    if [ -z "${WEBWARE_TOOLS_REV}" ]; then \
        echo "composer.lock does not pin webware/webware-tools" >&2; \
        exit 1; \
    fi; \
    curl -fsSL \
        "https://raw.githubusercontent.com/webinertia/webware-tools/${WEBWARE_TOOLS_REV}/mago.toml" \
        -o /tmp/webware-tools-mago.toml; \
    MAGO_VERSION="$(sed -nE 's/^[[:space:]]*version[[:space:]]*=[[:space:]]*"([0-9]+\.[0-9]+\.[0-9]+)".*/\1/p' /tmp/webware-tools-mago.toml | head -n1)"; \
    if [ -z "${MAGO_VERSION}" ]; then \
        echo "no version pin in webware-tools/mago.toml at ${WEBWARE_TOOLS_REV}" >&2; \
        exit 1; \
    fi; \
    curl -fsSL \
        "https://github.com/carthage-software/mago/releases/download/${MAGO_VERSION}/mago-${MAGO_VERSION}-${MAGO_TRIPLE}.tar.gz" \
        -o /tmp/mago.tar.gz; \
    tar -xzf /tmp/mago.tar.gz -C /tmp; \
    install -m 0755 "/tmp/mago-${MAGO_VERSION}-${MAGO_TRIPLE}/mago" /usr/local/bin/mago; \
    rm -rf /tmp/mago.tar.gz "/tmp/mago-${MAGO_VERSION}-${MAGO_TRIPLE}" /tmp/composer.lock /tmp/webware-tools-mago.toml; \
    mago --version

WORKDIR /app
