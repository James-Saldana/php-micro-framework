<?php

declare(strict_types=1);

namespace Glow\Providers;

use Glow\Cache\ArrayCache;
use Glow\Cache\CacheInterface;
use Glow\Cache\FileCache;

class CacheServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(CacheInterface::class, function ($app) {
            $driver = $app->config('cache.driver', 'array');

            return match ($driver) {
                'file' => new FileCache((string) $app->config('cache.path', $app->basePath('storage/cache'))),
                'array' => new ArrayCache(),
                default => new ArrayCache(),
            };
        });

        $this->app->alias(CacheInterface::class, 'cache');
    }
}
