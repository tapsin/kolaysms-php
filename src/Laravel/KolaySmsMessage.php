<?php

declare(strict_types=1);

namespace KolaySms\Laravel;

/**
 * Value object returned from a notification's toKolaySms() method.
 */
final class KolaySmsMessage
{
    /** @var string */
    private $to;

    /** @var string */
    private $message;

    public function __construct(string $to = '', string $message = '')
    {
        $this->to = $to;
        $this->message = $message;
    }

    /**
     * @param mixed $value Array with "to"/"message" keys, or a message string.
     */
    public static function from($value, string $fallbackTo = ''): self
    {
        if ($value instanceof self) {
            if ('' === $value->to && '' !== $fallbackTo) {
                return $value->to($fallbackTo);
            }

            return $value;
        }

        if (is_string($value)) {
            return new self($fallbackTo, $value);
        }

        if (is_array($value)) {
            $to = isset($value['to']) ? (string) $value['to'] : $fallbackTo;
            $message = isset($value['message']) ? (string) $value['message'] : '';

            return new self($to, $message);
        }

        return new self($fallbackTo, '');
    }

    public function to(string $number): self
    {
        $clone = clone $this;
        $clone->to = $number;

        return $clone;
    }

    public function message(string $message): self
    {
        $clone = clone $this;
        $clone->message = $message;

        return $clone;
    }

    public function getTo(): string
    {
        return $this->to;
    }

    public function getMessage(): string
    {
        return $this->message;
    }
}
