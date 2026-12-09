# Contract: Console commands

All commands extend `Symfony\Component\Console\Command\Command`, carry `#[AsCommand]`, live in
`Webware\Async\Console\`, and have factories in `Webware\Async\Console\Container\`. They are registered
under `Webware\Console\ConsoleInterface::class` so `webware-console` lists them. Requiredness is declared on
arguments only, and prompting belongs in `interact()`.

| Command | Arguments and options | Behaviour | Exit codes |
|---|---|---|---|
| `async:start` | `--workers=N`, `--host=`, `--port=`, `--hot-reload` | Starts the server through `Launcher\ServerLauncher`. In pool mode it builds no application itself (each worker does); at `workers = 1` it builds it in this process. Options override config for this run only. Blocks until stopped | 0 on graceful stop, 1 on bootstrap or bind failure (`start()` returned `false`), 2 on configuration error |
| `async:stop` | `--timeout=N` | Reads the pid file, sends SIGTERM, waits for exit up to the timeout | 0 stopped, 1 not running, 3 timeout |
| `async:reload` | | Signals the server to restart workers, keeping listeners open. Refuses when the recorded worker count is 1, since the extension reloads only in pool mode | 0 signalled, 1 not running, 4 single worker (reload unavailable) |
| `async:status` | | Prints running state, pid, worker count and listeners from the pid file. Runtime statistics are not available in v1 | 0 running, 1 not running |

Rules:

1. `async:start` MUST work as `php vendor/bin/webware async:start` and from the console menu.
2. `async:start` delegates to `Launcher\ServerLauncher`, so any other entry (including the optional runner)
   shares one start path. The command does not duplicate bootstrap logic.
3. Commands that need the extension check for it first and fail with `ExtensionNotLoadedException` text, exit 1.
4. `async:stop`, `async:reload` and `async:status` do not load the extension. They work from the pid file, so
   they can run in a plain PHP process on the same host.
5. No command writes outside the pid file and logs.
6. Command names do not collide with mezzio-swoole's `mezzio:swoole:*`, so both can be installed.
