# Configuration

Everything lives under the `http-server` key, exposed as `Webware\Async\ConfigProvider::HTTP_SERVER`. The constants on
`ConfigProvider` name every key, so no string keys are needed in application code.

```php
'http-server' => [
    'listeners'  => [['host' => '0.0.0.0', 'port' => 8080]],
    'workers'    => 4,
    'static'     => [['prefix' => '/assets/', 'root' => 'public/assets']],
    'hot_reload' => ['enabled' => true, 'paths' => ['src', 'config']],
    'log'        => ['severity' => 'warn', 'sinks' => [['type' => 'stderr']]],
],
```

## Lists and the config aggregator

The Laminas config aggregator appends list entries instead of replacing them. A list default in the provider would
therefore be joined by the application's own entries, producing a listener nobody asked for. Lists are empty in the
provider, and the code that reads each list applies the documented default when it is empty. The defaults in the tables
below are that documented default.

## Every key

| Key | Default | Notes |
|---|---|---|
| `listeners` | one HTTP/1.1 listener on `0.0.0.0:8080` | per entry: `host`, `port`, `path` for a unix socket, `protocol` (`http1`, `http2`, `http3`, `unix`), `tls` |
| `workers` | `1` | a positive integer or `auto`, see [workers.md](workers.md) |
| `max_workers` | `null` | caps what `auto` resolves to |
| `keep_alive_timeout` | `30` | seconds |
| `read_timeout` | `null` | seconds, no timeout unless set |
| `write_timeout` | `null` | seconds, no timeout unless set |
| `shutdown_timeout` | `10` | seconds allowed to drain |
| `max_body_size` | `10485760` | bytes |
| `max_connections` | `null` | extension limit |
| `max_inflight_requests` | `null` | extension limit |
| `backpressure_target_ms` | `20` | extension backpressure target |
| `compression` | `['enabled' => true]` | plus `level` (1 to 9), `brotli` (0 to 11), `zstd` (1 to 22), `min_size`, `mime_types` |
| `trusted_proxies` | `[]` | passed to the extension |
| `tls` | `null` | `certificate` and `private_key`, as readable paths |
| `static` | `[]` | see [static-files.md](static-files.md) |
| `hot_reload` | disabled | see [hot-reload.md](hot-reload.md) |
| `stream_threshold` | `1048576` | a body of known size up to this is buffered, larger is streamed |
| `bootstrap` | skeleton files | `autoload`, `container`, `pipeline`, `routes` |
| `pid_file` | `data/async/server.pid` | see [commands.md](commands.md) |
| `reset` | `[]` | accepted and validated, not applied in v1 |
| `log` | `severity: warn`, no sinks | see below |

## Listeners

```php
'listeners' => [
    ['host' => '0.0.0.0', 'port' => 8080],
    ['host' => '0.0.0.0', 'port' => 8443, 'tls' => true],
    ['path' => '/run/app.sock', 'protocol' => 'unix'],
],
```

A listener needs `host`/`port` or `path`. TLS listeners need the `tls` key at the top level with a certificate and a
private key: the validator fails with the listener index when one is missing.

Validation does not touch the filesystem. A certificate, key or watch path that does not exist fails when the extension
applies it at startup, which is reported as a configuration error with the path in the message.

## Bootstrap paths

`bootstrap` says which files build the application in each worker. Nulls mean the skeleton layout, resolved against the
application root:

| Key | Default |
|---|---|
| `autoload` | `vendor/autoload.php` |
| `container` | `config/container.php` |
| `pipeline` | `config/pipeline.php` |
| `routes` | `config/routes.php` when the file exists |

`routes.php` is used only when it exists, which is what lets a Webware application keep its routes in a container
delegator instead.

## Logging

Logging is the extension's own, not PSR-3. A sink is `stderr`, `stdout` or `file`, with an optional `format`
(`plain`, `logfmt`, `json`, `pretty`), `category` (`app`, `access`, `all`), `level` and `path`.

```php
'log' => [
    'severity' => 'info',
    'sinks'    => [
        ['type' => 'stderr', 'format' => 'pretty'],
        [
            'type'     => 'file',
            'path'     => 'data/log/access.log',
            'format'   => 'json',
            'category' => 'access',
            'level'    => 'info',
        ],
    ],
],
```

The `access` category is the OpenTelemetry access log: one record per request, with method, path, status and duration.
The package dispatches `ResponseSentEvent` for the same beat if the application wants its own handling.
