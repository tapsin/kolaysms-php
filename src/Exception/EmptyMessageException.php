<?php

declare(strict_types=1);

namespace KolaySms\Exception;

final class EmptyMessageException extends KolaySmsException
{
    public static function create(): self
    {
        return new self('The SMS message must not be empty.');
    }
}
