<?php

declare(strict_types=1);

namespace Glow\Providers;

use Glow\Validation\Validator;

class ValidationServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(Validator::class, function ($app) {
            return new Validator($app->has(\Glow\Database\Connection::class) ? $app->make(\Glow\Database\Connection::class) : null);
        });

        $this->app->alias(Validator::class, 'validator');
    }
}
