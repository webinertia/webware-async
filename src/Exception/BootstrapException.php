<?php

declare(strict_types=1);

namespace Webware\Async\Exception;

use RuntimeException;

final class BootstrapException extends RuntimeException implements ExceptionInterface {}
