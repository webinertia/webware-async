<?php

declare(strict_types=1);

namespace WebwareTestIntegration\Async\Fixtures\Mezzio;

use function bin2hex;
use function is_file;
use function random_bytes;

/**
 * Identifies the container, and therefore the worker, that built it: every worker builds its own container.
 *
 * The version is read while the container is built, so it only changes once the worker rebuilds after a reload.
 */
final readonly class WorkerIdentity
{
    public string $id;

    public string $version;

    public function __construct()
    {
        $this->id = bin2hex(random_bytes(
            length: 4,
        ));
        $file          = __DIR__ . '/../skeleton/config/version.php';
        $this->version = is_file($file) ? (string) require $file : 'unknown';
    }
}
