<?php

declare(strict_types=1);

namespace KolaySms\Exception;

final class InvalidPhoneException extends KolaySmsException
{
    public static function forInput(): self
    {
        return new self('The phone number is not a valid Turkish mobile number.');
    }
}
