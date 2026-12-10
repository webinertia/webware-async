<?php

declare(strict_types=1);

namespace Webware\Async\Exception;

use RuntimeException;

final class ExtensionNotLoadedException extends RuntimeException implements ExceptionInterface {}
