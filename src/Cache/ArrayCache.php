<?php

declare(strict_types=1);

namespace Glow\Cache;

class ArrayCache implements CacheInterface
{
    protected array $items = [];

    public function has(string $key): bool
    {
        return isset($this->items[$key]) && $this->items[$key]['expires'] > time();
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->has($key) ? $this->items[$key]['value'] : $default;
    }

    public function put(string $key, mixed $value, int $ttl = 3600): void
    {
        $this->items[$key] = ['value' => $value, 'expires' => time() + $ttl];
    }

    public function increment(string $key, int $amount = 1): int
    {
        $current = (int) $this->get($key, 0);

        $this->put($key, $current + $amount);

        return $current + $amount;
    }

    public function forget(string $key): void
    {
        unset($this->items[$key]);
    }

    public function flush(): void
    {
        $this->items = [];
    }
}
