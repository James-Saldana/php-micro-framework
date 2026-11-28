<?php

declare(strict_types=1);

namespace Glow\Routing;

use Closure;
use Glow\Http\Request;
use Glow\Http\Response;
use RuntimeException;

class Router
{
    protected array $routes = [];
    protected array $named = [];
    protected array $groupStack = [];
    protected Closure|null $fallback = null;

    public function get(string $pattern, Closure|string $handler): Route
    {
        return $this->addRoute('GET', $pattern, $handler);
    }

    public function post(string $pattern, Closure|string $handler): Route
    {
        return $this->addRoute('POST', $pattern, $handler);
    }

    public function put(string $pattern, Closure|string $handler): Route
    {
        return $this->addRoute('PUT', $pattern, $handler);
    }

    public function patch(string $pattern, Closure|string $handler): Route
    {
        return $this->addRoute('PATCH', $pattern, $handler);
    }

    public function delete(string $pattern, Closure|string $handler): Route
    {
        return $this->addRoute('DELETE', $pattern, $handler);
    }

    public function any(string $pattern, Closure|string $handler): Route
    {
        $route = $this->addRoute('GET', $pattern, $handler);

        foreach (['POST', 'PUT', 'PATCH', 'DELETE'] as $method) {
            $this->addRoute($method, $pattern, $handler)->name($route->getName());
        }

        return $route;
    }

    public function group(array $attributes, Closure $routes): void
    {
        $this->groupStack[] = $attributes;

        $routes($this);

        array_pop($this->groupStack);
    }

    public function addRoute(string $method, string $pattern, Closure|string $handler): Route
    {
        $prefix = '';
        $middleware = [];

        foreach ($this->groupStack as $group) {
            $prefix .= isset($group['prefix']) ? '/' . trim($group['prefix'], '/') : '';
            $middleware = array_merge($middleware, (array) ($group['middleware'] ?? []));
        }

        $pattern = '/' . trim($prefix . '/' . trim($pattern, '/'), '/') ?: '/';

        $route = new Route(strtoupper($method), $pattern, $handler, $middleware);

        $this->routes[] = $route;

        return $route;
    }

    public function fallback(Closure $handler): void
    {
        $this->fallback = $handler;
    }

    public function routes(): array
    {
        return $this->routes;
    }

    public function match(Request $request): ?Route
    {
        foreach ($this->routes as $route) {
            $parameters = $route->matches($request->method(), $request->path());

            if ($parameters !== null) {
                $request->setRouteParameters($parameters);

                return $route;
            }
        }

        return null;
    }

    public function url(string $name, array $parameters = []): string
    {
        foreach ($this->routes as $route) {
            if ($route->getName() === $name) {
                $uri = $route->pattern();

                foreach ($parameters as $key => $value) {
                    $uri = preg_replace("#\{({$key})(?::[^}]+)?\}#", (string) $value, $uri, 1);
                }

                return $uri;
            }
        }

        throw new RuntimeException("Router: no route named [{$name}].");
    }

    public function namedRoutes(): array
    {
        $named = [];
        foreach ($this->routes as $route) {
            if ($route->getName() !== '') {
                $named[$route->getName()] = $route;
            }
        }

        return $named;
    }
}
