<?php

declare(strict_types=1);

namespace KolaySms\Tests;

use Psr\SimpleCache\CacheInterface;

/**
 * Minimal PSR-16 cache for tests.
 */
final class ArrayCache implements CacheInterface
{
    /** @var array<string, array{value:mixed, expires:?int}> */
    private $items = [];

    public function get($key, $default = null)
    {
        if (!isset($this->items[$key])) {
            return $default;
        }
        $item = $this->items[$key];
        if (null !== $item['expires'] && $item['expires'] <= time()) {
            unset($this->items[$key]);

            return $default;
        }

        return $item['value'];
    }

    public function set($key, $value, $ttl = null): bool
    {
        $expires = null;
        if ($ttl instanceof \DateInterval) {
            $expires = (new \DateTimeImmutable())->add($ttl)->getTimestamp();
        } elseif (is_int($ttl) && $ttl > 0) {
            $expires = time() + $ttl;
        }
        $this->items[(string) $key] = [
            'value' => $value,
            'expires' => $expires,
        ];

        return true;
    }

    public function delete($key): bool
    {
        unset($this->items[(string) $key]);

        return true;
    }

    public function clear(): bool
    {
        $this->items = [];

        return true;
    }

    public function getMultiple($keys, $default = null)
    {
        $out = [];
        foreach ($keys as $key) {
            $out[$key] = $this->get($key, $default);
        }

        return $out;
    }

    public function setMultiple($values, $ttl = null): bool
    {
        foreach ($values as $key => $value) {
            $this->set($key, $value, $ttl);
        }

        return true;
    }

    public function deleteMultiple($keys): bool
    {
        foreach ($keys as $key) {
            $this->delete($key);
        }

        return true;
    }

    public function has($key): bool
    {
        if (!isset($this->items[$key])) {
            return false;
        }
        $item = $this->items[$key];
        if (null !== $item['expires'] && $item['expires'] <= time()) {
            unset($this->items[$key]);

            return false;
        }

        return true;
    }
}
