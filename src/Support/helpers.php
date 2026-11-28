<?php

declare(strict_types=1);

use Glow\Application;
use Glow\Auth\Authenticator;
use Glow\Cache\CacheInterface;
use Glow\Console\Console;
use Glow\Database\Connection;
use Glow\Events\Dispatcher;
use Glow\Routing\Router;
use Glow\Session\Store;
use Glow\Support\Logger;
use Glow\Validation\Validator;
use Glow\View\View;

function app(?string $abstract = null): mixed
{
    $instance = Application::$instance ?? null;

    if ($instance === null) {
        throw new RuntimeException('Application instance not set.');
    }

    if ($abstract === null) {
        return $instance;
    }

    return $instance->make($abstract);
}

function config(string $key, mixed $default = null): mixed
{
    return app()->config($key, $default);
}

function url(string $name, array $parameters = []): string
{
    return app(Router::class)->url($name, $parameters);
}

function view(string $template, array $data = []): string
{
    return app(View::class)->render($template, $data);
}

function db(): Connection
{
    return app(Connection::class);
}

function auth(): Authenticator
{
    return app(Authenticator::class);
}

function session(): Store
{
    return app(Store::class);
}

function events(): Dispatcher
{
    return app(Dispatcher::class);
}

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function logger(): Logger
{
    return app(Logger::class);
}

function cache(): CacheInterface
{
    return app(CacheInterface::class);
}

function validator(): Validator
{
    return app(Validator::class);
}

function console(): Console
{
    return app(Console::class);
}

function csrf_token(): string
{
    $middleware = new \Glow\Http\CsrfMiddleware(app(Store::class));

    return $middleware->token();
}

function old(string $key, mixed $default = null): mixed
{
    return app(Store::class)->old($key, $default);
}
