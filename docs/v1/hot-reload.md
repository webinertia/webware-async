# Hot reload

A change to a watched file makes the extension rebuild every worker, so the next request sees the new code with no
connection dropped and no restart to remember.

```php
'hot_reload' => [
    'enabled'     => true,
    'paths'       => ['src', 'config'],
    'extensions'  => ['php'],
    'debounce_ms' => 300,
    'max_hold_ms' => 2000,
],
```

or for one run:

```bash
php vendor/bin/webware async:start --hot-reload
```

`--hot-reload` switches the configured hot reload on; it does not replace configured paths, so a project with custom
paths keeps them.

| Key | Default | Meaning |
|---|---|---|
| `paths` | `src`, `config` when empty | directories watched, resolved against the application root |
| `extensions` | `php` when empty | file extensions that count as a change |
| `debounce_ms` | `300` | quiet period before a batch of changes triggers one reload |
| `max_hold_ms` | `2000` | longest a change waits for the batch to settle |

## It is a pool feature

Hot reload needs a second worker to take traffic while the first rebuilds. With one worker the flag has no effect and
the launcher writes a line to stderr rather than ignoring the setting silently. Start a pool:

```bash
php vendor/bin/webware async:start --workers=2 --hot-reload
```

## The bind-mount caveat

Two things can make an edit look ignored:

- **opcache.** The TrueAsync base image ships `opcache.validate_timestamps=0`, which means PHP does not look at file
  timestamps. Set `opcache.validate_timestamps=1` in development, or accept that only a restart picks the change up.
  The extension's own reload re-runs the bootloader, so a rebuilt worker still needs the opcache setting to see new code.
- **The mount itself.** A change made on the Windows side of a `wslc` bind mount raises no inotify event inside the
  container. The same edit made inside the container, through a Dev Container or a native volume, does.

When the editor writes on the host and the event never arrives, either make the change inside the container, or nudge
the watched file from inside it:

```bash
wslc exec <container> touch /app/config/routes.php
php vendor/bin/webware async:reload
```

`async:reload` is the reliable fallback: it does not depend on the watcher at all.
