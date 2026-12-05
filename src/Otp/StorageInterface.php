<?php

declare(strict_types=1);

namespace KolaySms\Otp;

/**
 * Pluggable key-value store for OTP records. Values must round-trip as arrays.
 */
interface StorageInterface
{
    /**
     * @return mixed Stored value, or null when missing or expired.
     */
    public function get(string $key);

    /**
     * @param mixed $value
     */
    public function set(string $key, $value, int $ttlSeconds): void;

    public function delete(string $key): void;
}
