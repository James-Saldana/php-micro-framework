<?php

declare(strict_types=1);

return [
    'name' => 'Glow',

    'providers' => [
        \Glow\Providers\RoutingServiceProvider::class,
        \Glow\Providers\EventServiceProvider::class,
        \Glow\Providers\DatabaseServiceProvider::class,
        \Glow\Providers\SessionServiceProvider::class,
        \Glow\Providers\AuthServiceProvider::class,
        \Glow\Providers\ViewServiceProvider::class,
        \Glow\Providers\LoggerServiceProvider::class,
        \Glow\Providers\CacheServiceProvider::class,
        \Glow\Providers\ValidationServiceProvider::class,
        \Glow\Providers\ConsoleServiceProvider::class,
    ],

    'middleware' => [
        // global middleware class names
    ],

    'debug' => (bool) ($_ENV['APP_DEBUG'] ?? false),

    'database' => [
        'driver' => $_ENV['DB_DRIVER'] ?? 'sqlite',
        'database' => $_ENV['DB_DATABASE'] ?? __DIR__ . '/../database/app.sqlite',
        'host' => $_ENV['DB_HOST'] ?? '127.0.0.1',
        'port' => $_ENV['DB_PORT'] ?? null,
        'username' => $_ENV['DB_USERNAME'] ?? null,
        'password' => $_ENV['DB_PASSWORD'] ?? null,
        'migrations' => __DIR__ . '/../database/migrations',
    ],

    'session' => [
        'name' => 'glow_session',
    ],

    'auth' => [
        'table' => 'users',
        'identifier' => 'email',
        'password_column' => 'password',
    ],

    'view' => [
        'path' => __DIR__ . '/../resources/views',
    ],

    'log' => [
        'path' => __DIR__ . '/../storage/logs',
        'channel' => 'glow',
    ],

    'cache' => [
        'driver' => $_ENV['CACHE_DRIVER'] ?? 'array',
        'path' => __DIR__ . '/../storage/cache',
    ],
];
