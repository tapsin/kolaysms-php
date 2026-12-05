<?php

declare(strict_types=1);

namespace KolaySms\Exception;

final class MissingTokenException extends KolaySmsException
{
    public static function create(): self
    {
        return new self('A KolaySMS API token is required.');
    }
}
