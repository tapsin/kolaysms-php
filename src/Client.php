<?php

declare(strict_types=1);

namespace KolaySms;

use KolaySms\Exception\EmptyMessageException;
use KolaySms\Exception\InvalidPhoneException;
use KolaySms\Exception\MissingTokenException;
use KolaySms\Http\CurlTransport;
use KolaySms\Http\TransportInterface;

/**
 * KolaySMS HTTP client.
 *
 * A successful API body contains "ID:" followed by a message id (confirmed format).
 * Failure bodies do not contain "ID:". The API token is never logged or returned.
 */
final class Client
{
    public const ENDPOINT = 'https://kolaysms.com.tr/api/send';

    /** @var string */
    private $token;

    /** @var bool */
    private $asciiMode;

    /** @var string */
    private $endpoint;

    /** @var int */
    private $timeout;

    /** @var TransportInterface */
    private $transport;

    /**
     * @param array<string, mixed> $options ascii_mode (bool, default true), endpoint, timeout
     */
    public function __construct(string $token, array $options = [], ?TransportInterface $transport = null)
    {
        $this->token = trim($token);
        $this->asciiMode = array_key_exists('ascii_mode', $options) ? (bool) $options['ascii_mode'] : true;
        $endpoint = isset($options['endpoint']) ? trim((string) $options['endpoint']) : '';
        $this->endpoint = '' !== $endpoint ? $endpoint : self::ENDPOINT;
        $timeout = isset($options['timeout']) ? (int) $options['timeout'] : 15;
        $this->timeout = $timeout > 0 ? $timeout : 15;
        $this->transport = null !== $transport ? $transport : new CurlTransport();
    }

    /**
     * Send an SMS. ASCII transliteration is applied when ascii_mode is on (the default).
     *
     * @throws MissingTokenException
     * @throws InvalidPhoneException
     * @throws EmptyMessageException
     * @throws \KolaySms\Exception\TransportException
     */
    public function send(string $number, string $message): MessageResult
    {
        if ('' === $this->token) {
            throw MissingTokenException::create();
        }

        $phone = Phone::normalize($number);
        if ('' === $phone) {
            throw InvalidPhoneException::forInput();
        }

        $message = trim($message);
        if ('' === $message) {
            throw EmptyMessageException::create();
        }

        if ($this->asciiMode) {
            $message = Transliterator::toAscii($message);
        }

        $response = $this->transport->post(
            $this->endpoint,
            [
                'token' => $this->token,
                'numara' => $phone,
                'mesaj' => $message,
            ],
            [],
            $this->timeout
        );

        $httpCode = $response->getStatusCode();
        $body = self::truncateBody($response->getBody());

        if ($httpCode < 200 || $httpCode >= 300) {
            return MessageResult::failure('http_error', $httpCode, $body);
        }

        $messageId = self::parseMessageId($body);
        if ('' === $messageId) {
            return MessageResult::failure('api_error', $httpCode, $body);
        }

        return MessageResult::success($httpCode, $body, $messageId);
    }

    /**
     * Extract the message ID from a KolaySMS API body.
     *
     * Success is a body containing "ID:xxxxxx". The prefix is matched
     * case-insensitively so "id:" is also accepted. The captured id is trimmed.
     * An empty capture is treated as missing (failure).
     */
    public static function parseMessageId(string $body): string
    {
        if ('' === $body) {
            return '';
        }
        if (1 !== preg_match('/ID:\s*(\S+)/i', $body, $matches)) {
            return '';
        }

        return trim($matches[1], " \t\n\r\0\x0B.,;");
    }

    public function isAsciiMode(): bool
    {
        return $this->asciiMode;
    }

    private static function truncateBody(string $body): string
    {
        if (strlen($body) > 1000) {
            return substr($body, 0, 1000);
        }

        return $body;
    }
}
