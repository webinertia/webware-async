<?php

declare(strict_types=1);

namespace Webware\Async\Exception;

use InvalidArgumentException;

final class ConfigurationException extends InvalidArgumentException implements ExceptionInterface {}
