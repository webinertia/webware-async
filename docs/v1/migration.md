# Migration from the exploratory API

An earlier revision of this package exposed an `AsyncServerInitializer` with an `AsyncHandlerFactoryInterface` and a
`webware-async` configuration key. That API is gone: it assumed a handler factory and a configuration shape that the
extension does not want.

## What changed

| Before | Now |
|---|---|
| `Webware\Async\Runtime\AsyncServerInitializer` | `Launcher\ServerLauncher`, started by `async:start` |
| `AsyncHandlerFactoryInterface`, bound by the application | `Bootstrap\WorkerBootstrap`, which builds the container, application, pipeline and routes |
| `'webware-async' => ['http-server' => [...]]` | `'http-server' => [...]` under the root config |
| `host` and `port` keys | `listeners`, a list of listener entries |
| `scheme` | Per-listener `tls`, and the request scheme from the connection |
| `PsrRequestFactory`, `PsrResponseEmitter` | `Http\RequestFactory`, `Http\ResponseEmitter` |
| `ExtendedServerInterface` | `Server\ServerAdapterInterface` |
| Manual `start()` call in `public/index.php` | `php vendor/bin/webware async:start` |

## Removed in this line of the package

- **The `reset` configuration key.** It was accepted and validated but never applied, so it advertised behaviour the
  package did not have. A configuration carrying it now fails validation, which is deliberate: an unknown key is a
  mistake worth hearing about. Request isolation is not in v1; the rule until it is, is that services stay stateless,
  and the planned seam is a `StateManager` over services that implement a `resetState()` contract.

## Migration

1. Remove the initializer from `public/index.php`, or delete the file's async branch. The server starts from the
   command line now, and `public/index.php` is untouched by this package.
2. Replace the `webware-async` config key with `http-server` at the root.
3. Replace `host` and `port` with one entry in `listeners`.
4. Delete any binding for `AsyncHandlerFactoryInterface`. The bootloader builds the application from `config/container.php`
   and applies `config/pipeline.php` and `config/routes.php`.
5. Replace any use of `PsrRequestFactory` or `PsrResponseEmitter` with `Http\RequestFactory` and `Http\ResponseEmitter`.
6. Start the server with `php vendor/bin/webware async:start` and stop it with Ctrl+C or `async:stop`.

Uploads are mapped by `Http\UploadedFileAdapter`, so `$request->getUploadedFiles()` keeps working without changes.
