<?php

declare(strict_types=1);

namespace Glow\Providers;

use Glow\Database\Connection;

class DatabaseServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(Connection::class, function ($app) {
            return Connection::make(
                $app->config('database', [])
            );
        });

        $this->app->alias(Connection::class, 'db');
    }
}
