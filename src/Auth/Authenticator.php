<?php

declare(strict_types=1);

namespace Glow\Auth;

use Glow\Database\Connection;
use Glow\Session\Store;

class Authenticator
{
    protected mixed $user = null;
    protected bool $userResolved = false;

    public function __construct(
        protected Connection $connection,
        protected Store $session,
        protected string $table = 'users',
        protected string $identifier = 'email',
        protected string $passwordColumn = 'password',
    ) {
    }

    public function attempt(string $identifier, string $password): bool
    {
        $user = $this->connection->table($this->table)
            ->where($this->identifier, '=', $identifier)
            ->first();

        if ($user === null) {
            return false;
        }

        $hash = (string) ($user[$this->passwordColumn] ?? '');

        if (!password_verify($password, $hash)) {
            return false;
        }

        $this->login($user);

        return true;
    }

    public function login(array $user): void
    {
        $this->session->put('auth_id', $user['id'] ?? null);
        $this->session->regenerate();

        $this->user = $user;
        $this->userResolved = true;
    }

    public function loginUsingId(mixed $id): void
    {
        $user = $this->connection->table($this->table)->where('id', '=', $id)->first();

        if ($user === null) {
            return;
        }

        $this->login($user);
    }

    public function logout(): void
    {
        $this->user = null;
        $this->userResolved = true;
        $this->session->forget('auth_id');
        $this->session->regenerate();
    }

    public function user(): ?array
    {
        if (!$this->userResolved) {
            $this->user = $this->resolveUser();
            $this->userResolved = true;
        }

        return $this->user;
    }

    public function id(): mixed
    {
        return $this->session->get('auth_id');
    }

    public function check(): bool
    {
        return $this->user() !== null;
    }

    public function guest(): bool
    {
        return !$this->check();
    }

    protected function resolveUser(): ?array
    {
        $id = $this->session->get('auth_id');

        if ($id === null) {
            return null;
        }

        return $this->connection->table($this->table)->where('id', '=', $id)->first();
    }
}
