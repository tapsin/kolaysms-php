<?php

declare(strict_types=1);

namespace KolaySms;

use KolaySms\Exception\ApiException;
use KolaySms\Exception\KolaySmsException;

/**
 * Outcome of Client::send(). The API token is never included.
 */
final class MessageResult
{
    /** @var bool */
    private $success;

    /** @var int */
    private $httpCode;

    /** @var string */
    private $body;

    /** @var string */
    private $errorCode;

    /** @var string */
    private $messageId;

    public function __construct(bool $success, int $httpCode, string $body, string $errorCode, string $messageId)
    {
        $this->success = $success;
        $this->httpCode = $httpCode;
        $this->body = $body;
        $this->errorCode = $errorCode;
        $this->messageId = $messageId;
    }

    public static function success(int $httpCode, string $body, string $messageId): self
    {
        return new self(true, $httpCode, $body, '', $messageId);
    }

    public static function failure(string $errorCode, int $httpCode = 0, string $body = ''): self
    {
        return new self(false, $httpCode, $body, $errorCode, '');
    }

    public function isSuccess(): bool
    {
        return $this->success;
    }

    public function getHttpCode(): int
    {
        return $this->httpCode;
    }

    /**
     * Raw (truncated) response body. On failure this is the error body.
     */
    public function getBody(): string
    {
        return $this->body;
    }

    /**
     * Machine-readable error code, empty on success.
     */
    public function getErrorCode(): string
    {
        return $this->errorCode;
    }

    /**
     * Message id parsed from an "ID:…" body, or an empty string on failure.
     */
    public function getMessageId(): string
    {
        return $this->messageId;
    }

    /**
     * Throw a typed exception when the result is not a success.
     *
     * @throws ApiException
     * @throws KolaySmsException
     */
    public function throwOnFailure(): self
    {
        if ($this->success) {
            return $this;
        }

        $message = '' !== $this->body ? $this->body : $this->errorCode;
        throw new ApiException($message, $this->body, $this->httpCode, $this->errorCode);
    }
}
