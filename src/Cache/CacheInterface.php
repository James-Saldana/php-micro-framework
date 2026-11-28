<?php

declare(strict_types=1);

namespace Glow\Cache;

interface CacheInterface
{
    public function has(string $key): bool;

    public function get(string $key, mixed $default = null): mixed;

    public function put(string $key, mixed $value, int $ttl = 3600): void;

    public function increment(string $key, int $amount = 1): int;

    public function forget(string $key): void;

    public function flush(): void;
}
