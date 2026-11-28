<?php

declare(strict_types=1);

namespace Glow\Session;

class Store
{
    protected bool $started = false;

    public function __construct(protected string $name = 'glow_session')
    {
    }

    public function start(): void
    {
        if ($this->started) {
            return;
        }

        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_name($this->name);
            session_start();
        }

        $this->started = true;
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $this->start();

        return $_SESSION[$key] ?? $default;
    }

    public function put(string $key, mixed $value): void
    {
        $this->start();
        $_SESSION[$key] = $value;
    }

    public function has(string $key): bool
    {
        $this->start();

        return isset($_SESSION[$key]);
    }

    public function forget(string $key): void
    {
        $this->start();
        unset($_SESSION[$key]);
    }

    public function flash(string $key, mixed $value): void
    {
        $this->start();
        $_SESSION['_flash'][$key] = $value;
    }

    public function getFlash(string $key, mixed $default = null): mixed
    {
        $this->start();

        $value = $_SESSION['_flash'][$key] ?? $default;
        unset($_SESSION['_flash'][$key]);

        return $value;
    }

    public function flashOld(array $input): void
    {
        $this->start();
        $_SESSION['_flash']['old'] = $input;
    }

    public function old(string $key, mixed $default = null): mixed
    {
        return $this->getFlash('old', [])[$key] ?? $default;
    }

    public function regenerate(): void
    {
        $this->start();

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }

    public function invalidate(): void
    {
        $this->start();
        $_SESSION = [];
        $this->regenerate();
    }

    public function all(): array
    {
        $this->start();

        return $_SESSION;
    }
}
