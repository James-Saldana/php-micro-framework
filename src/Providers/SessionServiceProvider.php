<?php

declare(strict_types=1);

namespace Glow\Providers;

use Glow\Session\Store;

class SessionServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(Store::class, function ($app) {
            return new Store((string) $app->config('session.name', 'glow_session'));
        });

        $this->app->alias(Store::class, 'session');
    }
}
