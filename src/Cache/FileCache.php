<?php

declare(strict_types=1);

namespace Glow\Cache;

use RuntimeException;

class FileCache implements CacheInterface
{
    public function __construct(protected string $path)
    {
    }

    public function has(string $key): bool
    {
        return $this->get($key, '__missing__') !== '__missing__';
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $file = $this->file($key);

        if (!is_file($file)) {
            return $default;
        }

        $payload = unserialize((string) file_get_contents($file), ['allowed_classes' => false]);

        if (!is_array($payload) || $payload['expires'] <= time()) {
            $this->forget($key);

            return $default;
        }

        return $payload['value'];
    }

    public function put(string $key, mixed $value, int $ttl = 3600): void
    {
        $directory = rtrim($this->path, '/');

        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new RuntimeException("Cache: cannot create directory [{$directory}].");
        }

        file_put_contents(
            $this->file($key),
            serialize(['value' => $value, 'expires' => time() + $ttl]),
            LOCK_EX,
        );
    }

    public function increment(string $key, int $amount = 1): int
    {
        $current = (int) $this->get($key, 0);

        $this->put($key, $current + $amount);

        return $current + $amount;
    }

    public function forget(string $key): void
    {
        $file = $this->file($key);

        if (is_file($file)) {
            unlink($file);
        }
    }

    public function flush(): void
    {
        foreach (glob(rtrim($this->path, '/') . '/*.cache') ?: [] as $file) {
            unlink($file);
        }
    }

    protected function file(string $key): string
    {
        return rtrim($this->path, '/') . '/' . sha1($key) . '.cache';
    }
}
