<?php

declare(strict_types=1);

namespace Glow\Providers;

use Glow\Auth\Authenticator;
use Glow\Database\Connection;
use Glow\Session\Store;

class AuthServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(Authenticator::class, function ($app) {
            return new Authenticator(
                $app->make(Connection::class),
                $app->make(Store::class),
                (string) $app->config('auth.table', 'users'),
                (string) $app->config('auth.identifier', 'email'),
                (string) $app->config('auth.password_column', 'password'),
            );
        });

        $this->app->alias(Authenticator::class, 'auth');
    }
}
