<?php

declare(strict_types=1);

namespace KolaySms\Exception;

/**
 * The HTTP call succeeded enough to return a body, but it was not a success (no ID:).
 */
final class ApiException extends KolaySmsException
{
    /** @var string */
    private $body;

    /** @var int */
    private $httpCode;

    /** @var string */
    private $errorCode;

    public function __construct(string $message, string $body, int $httpCode, string $errorCode)
    {
        parent::__construct($message, $httpCode);
        $this->body = $body;
        $this->httpCode = $httpCode;
        $this->errorCode = $errorCode;
    }

    public function getBody(): string
    {
        return $this->body;
    }

    public function getHttpCode(): int
    {
        return $this->httpCode;
    }

    public function getErrorCode(): string
    {
        return $this->errorCode;
    }
}
