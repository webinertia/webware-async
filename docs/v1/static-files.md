# Static files

The extension serves static files itself, before the PHP handler runs, so a mount costs nothing in PHP and nothing in
worker time.

```php
'static' => [[
    'prefix' => '/assets/',
    'root'   => 'public/assets',
]],
```

`prefix` must start and end with `/`, and no two mounts may share one. `root` is resolved against the application root.

## Per-mount options

| Key | Default | Meaning |
|---|---|---|
| `index` | extension default | file names tried for a directory request |
| `on_missing` | `next` | `next` falls through to the pipeline, which is where a 404 comes from; `not_found` answers the 404 itself |
| `dotfiles` | `deny` | `deny`, `allow` or `ignore` |
| `symlinks` | `reject` | `reject`, `follow` or `owner_match` |
| `precompressed` | extension default | precompressed variants to prefer, for example `br`, `gzip` |
| `etag` | extension default | emit an entity tag |
| `cache_control` | extension default | the `Cache-Control` value for served files |
| `hide` | none | paths that must never be served |
| `mime_types` | extension table | overrides, extension to type |

## Missing files

With `on_missing: next`, a request for a file that does not exist continues down the pipeline. The application then
decides: its own 404 handler, a redirect, a generated placeholder. A dotfile is treated the same way when dotfiles are
denied, so a hidden file never becomes an information leak.
