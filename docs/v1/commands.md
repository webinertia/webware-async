# Commands

| Command | Options | Purpose | Exit codes |
|---|---|---|---|
| `async:start` | `--workers=N`, `--host=`, `--port=`, `--hot-reload` | Starts the server through `Launcher\ServerLauncher` | 0 stopped, 1 bootstrap or bind failure, 2 configuration error |
| `async:stop` | `--timeout=N` | Sends `SIGTERM` to the recorded pid and waits for exit | 0 stopped, 1 not running, 3 timeout |
| `async:reload` | | Signals the server to rebuild its workers | 0 signalled, 1 not running, 4 single worker |
| `async:status` | | Prints running state, pid, worker count and listeners | 0 running, 1 not running |

## Starting

```bash
php vendor/bin/webware async:start
php vendor/bin/webware async:start --port=9000 --workers=4
php vendor/bin/webware async:start --hot-reload
```

`async:start` blocks until the server stops. The options override the configuration for that run only: they do not write
anything back to the configuration files.

## Stopping

Ctrl+C in the terminal where the server runs is the normal stop, and it is graceful: `SIGINT` is caught, the listeners
close, the request in flight completes, and the process exits 0. `SIGTERM` and `SIGQUIT` do the same, which covers
`docker stop`, `wslc stop` and signals from a supervisor.

When the terminal is gone, stop the server from anywhere on the same host:

```bash
php vendor/bin/webware async:stop
```

That command is a separate process, so it cannot reach the running server's `HttpServer` object. It reads the pid file
and sends a signal; the server process owns the graceful shutdown.

## Reloading

```bash
php vendor/bin/webware async:reload
```

Reload restarts the workers while the listeners stay open, so a client does not have to reconnect. It is a pool feature:
with one worker the command exits 4 and says so, because there is no second worker to hand traffic to. In development,
hot reload is usually the better tool.

A reload is not guaranteed lossless: a request being served by a worker that restarts can be dropped. When nothing may
be lost, stop and start instead.

## Status

```bash
php vendor/bin/webware async:status
```

Prints what the pid file recorded: pid, worker count and listeners. Runtime counters are not available, because
`HttpServer::getStats()` only works inside the server process.

## The pid file

`pid_file` defaults to `data/async/server.pid`, and the record is JSON:

```json
{"pid": 4821, "workers": 4, "listeners": ["0.0.0.0:8080"]}
```

It is written after the configuration is applied and removed on shutdown. A crashed run leaves a stale record, and the
next start replaces it rather than refusing to start. A second `async:start` while one is running exits 1 with
"already running".

The control commands do not load the extension. They read the pid file, so they work in a plain PHP process on the same
host.
