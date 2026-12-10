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

## Running as root, and bind mounts

- **Root is fine for development, not for production.** The server writes one file, the pid file. Give that directory to
  the runtime user and run unprivileged.
- **A bind mount on Windows is a virtiofs mount.** It works, but two things follow: file watching inside the container
  does not see host-side edits, and file I/O is slower than a native volume. For hot reload, edit inside the container
  or use `async:reload`. For dependency trees, a named volume is much faster than a bind mount.

## Multiple replicas

Each server instance needs its own pid file. Two containers sharing a mounted `data/` directory would fight over
`data/async/server.pid`, so either keep the directory inside the container or set `pid_file` per instance.

Behind a load balancer, run the server at `workers = 1` per replica and scale with replicas: that keeps memory per
replica predictable and makes the load balancer, not the extension, the scheduling authority.
