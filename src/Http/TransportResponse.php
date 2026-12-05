<?php

declare(strict_types=1);

namespace KolaySms\Http;

/**
 * HTTP response returned by a transport. The request token is never stored here.
 */
final class TransportResponse
{
    /** @var int */
    private $statusCode;

    /** @var string */
    private $body;

    public function __construct(int $statusCode, string $body)
    {
        $this->statusCode = $statusCode;
        $this->body = $body;
    }

    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    public function getBody(): string
    {
        return $this->body;
    }
}
