<?php

declare(strict_types=1);

namespace KolaySms\Exception;

final class OtpException extends KolaySmsException
{
    /** @var string */
    private $errorCode;

    public function __construct(string $message, string $errorCode)
    {
        parent::__construct($message);
        $this->errorCode = $errorCode;
    }

    public function getErrorCode(): string
    {
        return $this->errorCode;
    }
}
