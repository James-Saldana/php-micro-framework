<?php

declare(strict_types=1);

namespace Glow;

use Closure;
use Glow\Container\Container;
use Glow\Events\Dispatcher;
use Glow\Http\Request;
use Glow\Http\Response;
use Glow\Providers\ServiceProvider;
use Glow\Routing\Router;
use RuntimeException;

class Application extends Container
{
    protected string $basePath;
    protected array $config = [];
    protected array $providers = [];
    protected bool $booted = false;
    protected array $globalMiddleware = [];

    public static ?Application $instance = null;

    public function __construct(string $basePath)
    {
        static::$instance = $this;

        $this->basePath = rtrim($basePath, '/');

        $this->instance(Application::class, $this);
        $this->alias(Application::class, 'app');
        $this->instance(Container::class, $this);
    }

    public function basePath(string $path = ''): string
    {
        return $this->basePath . ($path !== '' ? '/' . ltrim($path, '/') : '');
    }

    public function configPath(): string
    {
        return $this->basePath('config');
    }

    public function withConfig(array $config): static
    {
        $this->config = array_merge($this->config, $config);

        return $this;
    }

    public function loadConfig(string $file): static
    {
        if (is_file($file)) {
            $this->withConfig(require $file);
        }

        return $this;
    }

    public function config(string $key, mixed $default = null): mixed
    {
        $segments = explode('.', $key);
        $value = $this->config;

        foreach ($segments as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                return $default;
            }
            $value = $value[$segment];
        }

        return $value;
    }

    public function register(ServiceProvider|string $provider): ServiceProvider
    {
        if (is_string($provider)) {
            $provider = new $provider($this);
        }

        $provider->register();

        $this->providers[] = $provider;

        if ($this->booted) {
            $provider->boot();
        }

        return $provider;
    }

    public function boot(): void
    {
        if ($this->booted) {
            return;
        }

        foreach ($this->providers as $provider) {
            $provider->boot();
        }

        $this->booted = true;
    }

    public function isBooted(): bool
    {
        return $this->booted;
    }

    public function providers(): array
    {
        return $this->providers;
    }

    public function middleware(array|string $middleware): static
    {
        $middleware = is_array($middleware) ? $middleware : [$middleware];

        $this->globalMiddleware = array_values(array_unique(
            array_merge($this->globalMiddleware, $middleware)
        ));

        return $this;
    }

    public function globalMiddleware(): array
    {
        return $this->globalMiddleware;
    }

    public function routes(Closure $routes): void
    {
        $routes($this->make(Router::class));
    }

    public function handle(Request $request): Response
    {
        $this->boot();

        $router = $this->make(Router::class);

        $route = $router->match($request);

        if ($route === null) {
            return $this->notFoundResponse($request);
        }

        $middleware = array_values(array_unique(
            array_merge($this->globalMiddleware, $route->middlewareStack())
        ));

        $pipeline = $this->make(\Glow\Http\MiddlewarePipeline::class);

        return $pipeline->send($request, $middleware, function (Request $request) use ($route): Response {
            $parameters = array_merge(
                ['request' => $request],
                $request->routeParameters()
            );

            $result = $this->call($route->handler(), $parameters);

            return $this->toResponse($result);
        });
    }

    public function run(): void
    {
        $request = Request::capture();

        try {
            $response = $this->handle($request);
        } catch (\Throwable $exception) {
            $response = $this->exceptionResponse($exception);
        }

        $response->send();
    }

    public function terminate(Request $request, Response $response): void
    {
        $this->make(Dispatcher::class)->dispatch(
            new \Glow\Events\KernelTerminated($request, $response)
        );
    }

    protected function toResponse(mixed $result): Response
    {
        if ($result instanceof Response) {
            return $result;
        }

        if (is_array($result)) {
            return Response::json($result);
        }

        if (is_string($result)) {
            return Response::html($result);
        }

        if ($result === null) {
            return Response::make('');
        }

        return Response::json($result);
    }

    protected function notFoundResponse(Request $request): Response
    {
        return Response::json(['error' => 'Not Found'], 404);
    }

    protected function exceptionResponse(\Throwable $exception): Response
    {
        $this->make(Dispatcher::class)->dispatch($exception);

        return Response::json([
            'error' => 'Internal Server Error',
            'message' => $exception->getMessage(),
        ], 500);
    }
}
