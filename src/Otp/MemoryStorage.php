<?php

declare(strict_types=1);

namespace KolaySms\Otp;

/**
 * In-memory OTP store. Intended for tests and single-process use.
 */
final class MemoryStorage implements StorageInterface
{
    /** @var array<string, array{value:mixed, expires:int}> */
    private $items = [];

    /** @var callable */
    private $clock;

    public function __construct(?callable $clock = null)
    {
        $this->clock = null !== $clock ? $clock : static function (): int {
            return time();
        };
    }

    public function get(string $key)
    {
        if (!isset($this->items[$key])) {
            return null;
        }

        $item = $this->items[$key];
        if ($item['expires'] > 0 && $item['expires'] <= $this->now()) {
            unset($this->items[$key]);

            return null;
        }

        return $item['value'];
    }

    public function set(string $key, $value, int $ttlSeconds): void
    {
        $expires = $ttlSeconds > 0 ? $this->now() + $ttlSeconds : 0;
        $this->items[$key] = [
            'value' => $value,
            'expires' => $expires,
        ];
    }

    public function delete(string $key): void
    {
        unset($this->items[$key]);
    }

    private function now(): int
    {
        return (int) call_user_func($this->clock);
    }
}
