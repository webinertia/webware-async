# Quickstart: Mezzio Async Runtime

Target experience once the feature is built. Used as the acceptance walk-through.

## 1. Install

```bash
composer require webware/webware-async
```

The Laminas component installer adds `Webware\Async\ConfigProvider` after the Mezzio and
httphandlerrunner providers. Optional: `composer require --dev webware/webware-console` for the menu.

## 2. Run inside the TrueAsync image

```bash
wslc run --rm -p 8080:8080 -v C:\path\to\app:/app -w /app trueasync/php-true-async:1.1.0-php8.6 php vendor/bin/webware async:start
```

(CI runners keep using `docker run` with the same arguments.)

Expected: the server starts, reports its listeners and worker count, and `curl http://localhost:8080/` returns
the application's home page. No file in `config/` or `src/` was edited.

## 3. Same thing from the console

```bash
php vendor/bin/webware async:start
php vendor/bin/webware menu          # async:* commands are listed
php vendor/bin/webware async:status
php vendor/bin/webware async:stop
```

## 4. Tune

```php
// config/autoload/async.global.php
use Webware\Async\ConfigProvider;

return [
    ConfigProvider::HTTP_SERVER => [
        'workers' => 4,
        'static'  => [['prefix' => '/assets/', 'root' => 'public/assets']],
    ],
];
```

## 5. Develop

Set `hot_reload.enabled` with `workers` of 2 or more. When you save a file from inside the container (a Dev Container,
or a native volume), the next request runs the new code. A save made on the Windows side of a `wslc` bind mount raises
no change event inside the container and does not reload: run `wslc exec <container> touch <file>` after the edit, or
send `SIGHUP` with `php vendor/bin/webware async:reload`. See `docs/v1/containers.md`.

## 6. Verify the guarantees

| Check | Expected |
|---|---|
| `git status` after steps 1 to 3 | only `composer.json`, `composer.lock`, and config files the installer touched |
| `php -S localhost:8080 -t public` | the application still works, async package inert |
| Two concurrent requests that each set `request_context()` values | no cross-talk |
| `kill` one worker | next request still answered |
