# Workers

`workers` decides how the application is built, and therefore how much memory the server uses and how much it can do at
once.

| Setting | Application built | Reload available |
|---|---|---|
| `1` (default) | in the server process, before the server starts | no |
| `2` or more | once per worker, by the bootloader, so each worker has its own container | yes |
| `auto` | as `2` or more, resolved with `Async\available_parallelism()` | yes |

## One worker

One worker runs coroutines in a single process. The application is built once, before the server starts, and every
request runs in a coroutine on that build. It is the smallest footprint and the right default for a small site, a
development server, or a container with one CPU.

What it cannot do: reload. Hot reload needs a second worker to take traffic while the first rebuilds, so it has no
effect, and the launcher says so on stderr at startup:

```text
[webware-async] Hot reload needs a worker pool, and the server runs one worker. Start it with --workers above 1.
```

## A pool

With two or more workers the extension forks workers and each one runs the bootloader, which builds its own container,
pipeline and routes. Nothing is shared between workers, which is what makes the model safe: no lock, no cross-worker
cache, no request state leaking between workers by construction. It is also why a pool costs memory in proportion to
the worker count.

Measured on a 16 CPU host with the `mezzio-true-async` demo application:

| Scenario | One worker | Four workers |
|---|---|---|
| `/ping`, k6, 200 VUs | 19.9k req/s | 43.8k req/s |
| Home page | 5.2k req/s, 9.6 ms average | 18.1k req/s, 2.7 ms average |
| Resident memory, idle | about 46 MiB | about 52 MiB |

`max_workers` caps `auto`, which is the setting to use when the container has a lower CPU quota than the host.

## Choosing

- Start at `1`. Raise it only when measured latency or throughput asks for it.
- A pool is opt-in on purpose: doubling the workers doubles the container builds, and most applications do not need it.
- `auto` is convenient on a dedicated host and a trap in a shared container. Pair it with `max_workers`.

## What a worker owns

Each worker builds: the container, the `Mezzio\Application`, the pipeline and the routes. A lifecycle event,
`WorkerStartedEvent`, is dispatched once per worker with its id, so an application can see how many workers came up.
