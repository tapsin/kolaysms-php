<?php

declare(strict_types=1);

namespace KolaySms\Otp;

use Psr\SimpleCache\CacheInterface;
use Psr\SimpleCache\InvalidArgumentException;

/**
 * OTP store backed by a PSR-16 cache.
 */
final class Psr16Storage implements StorageInterface
{
    /** @var CacheInterface */
    private $cache;

    public function __construct(CacheInterface $cache)
    {
        $this->cache = $cache;
    }

    public function get(string $key)
    {
        try {
            $value = $this->cache->get($key, null);
        } catch (InvalidArgumentException $exception) {
            return null;
        }

        return $value;
    }

    public function set(string $key, $value, int $ttlSeconds): void
    {
        try {
            $this->cache->set($key, $value, $ttlSeconds > 0 ? $ttlSeconds : null);
        } catch (InvalidArgumentException $exception) {
            // Invalid keys are treated as a no-op; the OTP layer will fail closed.
        }
    }

    public function delete(string $key): void
    {
        try {
            $this->cache->delete($key);
        } catch (InvalidArgumentException $exception) {
            // Same as a missing key.
        }
    }
}
