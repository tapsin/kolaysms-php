<?php

declare(strict_types=1);

namespace KolaySms\Otp;

/**
 * Outcome of sending or verifying a one-time code. The plaintext code is never included.
 */
final class OtpResult
{
    /** @var bool */
    private $success;

    /** @var string */
    private $errorCode;

    /** @var int */
    private $retryAfter;

    public function __construct(bool $success, string $errorCode = '', int $retryAfter = 0)
    {
        $this->success = $success;
        $this->errorCode = $errorCode;
        $this->retryAfter = $retryAfter;
    }

    public static function ok(): self
    {
        return new self(true);
    }

    public static function fail(string $errorCode, int $retryAfter = 0): self
    {
        return new self(false, $errorCode, $retryAfter);
    }

    public function isSuccess(): bool
    {
        return $this->success;
    }

    public function isValid(): bool
    {
        return $this->success;
    }

    public function getErrorCode(): string
    {
        return $this->errorCode;
    }

    public function getRetryAfter(): int
    {
        return $this->retryAfter;
    }
}
