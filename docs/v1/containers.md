# Containers

The server is a normal PHP process, so a container needs two things: a PHP build with the extensions, and a command
that starts the server.

## What the image must provide

| Requirement | Why |
|---|---|
| PHP 8.6 or newer | the package requires it |
| `ext-true_async` | the coroutine runtime |
| `ext-true_async_server` | the HTTP server |
| the application and its `vendor/` | the worker bootstrap builds from `config/container.php` |

`trueasync/php-true-async:1.1.0-php8.6` provides both extensions. Building PHP 8.6 with them from scratch is possible
but there is no reason to.

## A minimal adopter image

```dockerfile
FROM trueasync/php-true-async:1.1.0-php8.6

WORKDIR /app

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY composer.json composer.lock ./
RUN composer install --no-interaction --no-progress --no-dev --prefer-dist

COPY . .

# The pid file lives under data/, which must be writable by the runtime user.
RUN mkdir -p data/async && chown -R www-data:www-data data

USER www-data

EXPOSE 8080

CMD ["php", "vendor/bin/webware", "async:start"]
```

## Compose service

```yaml
services:
  app:
    build: .
    stop_signal: SIGTERM
    stop_grace_period: 15s
    ports:
      - "127.0.0.1:8080:8080"

```

`stop_signal: SIGTERM` matters. The server drains on `SIGTERM`, `SIGINT` and `SIGQUIT`; anything else is not caught and
cuts requests off. `stop_grace_period` should be at least `shutdown_timeout` plus a moment, so the drain finishes
before the runtime escalates to `SIGKILL`.

## The same thing without compose

```bash
docker run --rm -i -t \
  --name app \
  --stop-signal SIGTERM \
  -p 127.0.0.1:8080:8080 \
  -v "$PWD:/app" \
  app:latest
```

On a machine where containers run on `wslc` rather than Docker Desktop, the equivalent is:

```bash
wslc run --rm -v "C:\path\to\app:/app" -w /app -p 8080:8080 app:latest
wslc ps
```

## The services in this repository

`compose.yml` carries three services. Only `tooling` starts by default, so `docker compose up -d` keeps its old meaning;
the other two are behind profiles.

| Service | Profile | What it does |
|---|---|---|
| `tooling` | none | `sleep infinity`, for `docker compose exec tooling ...` |
| `server` | `server` | runs the integration fixture app through the launcher, on `127.0.0.1:8080` |
| `integration` | `integration` | runs `composer test-integration` against the mounted working tree |

```bash
docker compose --profile server up server
docker compose --profile integration run --rm integration
```

`server` is the honest smoke test of this package: the command is the one a deployment uses, `SIGTERM` is set so the
launcher drains, and the app it serves is the fixture the integration suite uses. On a machine where containers run on
`wslc`, the equivalent is `wslc run` with the same command and mount.

## The PHP ini the runtime reads

The TrueAsync base image scans `/etc/php.d`, not the official image's `/usr/local/etc/php/conf.d`. An ini file dropped
into the latter is silently ignored, which looks exactly like an ini whose settings do not take:

```bash
# mounts docker/php-dev.ini where this image actually looks
-v ./docker/php-dev.ini:/etc/php.d/zz-webware-dev.ini:ro
```

`docker/php-dev.ini` sets error display, a larger memory limit and `opcache.validate_timestamps=1`, which hot reload
needs and the base image ships turned off. It is mounted rather than baked in, so the aligned `Dockerfile` stays a copy
of the preset artifact with only the two build argument deviations.

BYO images differ: check `php -i | grep 'Scan this dir'` and put the file where that build looks.

## Which URL to open

`http://localhost:8080` and `http://127.0.0.1:8080` both reach the server, and nothing in the package prefers either:
the request URI is built from the `Host` header, so open the name you want to see in links and redirects.

IPv6 loopback is the exception. `wslc` publishes IPv4 only, so `http://[::1]:8080` is refused while `localhost` works
through its IPv4 address. A client that insists on `::1` can be served by a Windows port proxy, from an elevated shell:

```powershell
netsh interface portproxy add v6tov4 listenaddress=::1 listenport=8080 connectaddress=127.0.0.1 connectport=8080
```

Docker Desktop publishes IPv6 with `-p [::1]:8080:8080` when the daemon has IPv6 enabled.

## Running as root, and bind mounts

- **Root is fine for development, not for production.** The server writes one file, the pid file. Give that directory to
  the runtime user and run unprivileged.
- **A bind mount on Windows is a virtiofs mount.** It works, but two things follow: file watching inside the container
  does not see host-side edits, and file I/O is slower than a native volume. For hot reload, edit inside the container
  or use `async:reload`. For dependency trees, a named volume is much faster than a bind mount.

## Relocating a deployment

If the application caches its merged configuration, the cache carries absolute paths from wherever it was generated: a
template map pointing at `/workspace/...` will 500 on the first request after the tree moves, with the failure naming a
file that does not exist. Clear the cache when relocating, or leave it out of the image:

```bash
rm -f data/cache/config-cache.php
```

## Multiple replicas

Each server instance needs its own pid file. Two containers sharing a mounted `data/` directory would fight over
`data/async/server.pid`, so either keep the directory inside the container or set `pid_file` per instance.

Behind a load balancer, run the server at `workers = 1` per replica and scale with replicas: that keeps memory per
replica predictable and makes the load balancer, not the extension, the scheduling authority.
