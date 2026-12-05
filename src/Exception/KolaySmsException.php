<?php

declare(strict_types=1);

namespace KolaySms\Exception;

use RuntimeException;

/**
 * Base exception for this library. The API token is never included in messages.
 */
class KolaySmsException extends RuntimeException
{
}
