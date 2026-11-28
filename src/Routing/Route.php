<?php

declare(strict_types=1);

namespace Glow\Routing;

use Closure;

class Route
{
    protected string $name = '';

    public function __construct(
        protected string $method,
        protected string $pattern,
        protected Closure|string $handler,
        protected array $middleware = [],
    ) {
    }

    public static function make(string $method, string $pattern, Closure|string $handler): static
    {
        return new static($method, $pattern, $handler);
    }

    public function middleware(array|string $middleware): static
    {
        $middleware = is_array($middleware) ? $middleware : [$middleware];

        $this->middleware = array_values(array_unique(
            array_merge($this->middleware, $middleware)
        ));

        return $this;
    }

    public function name(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function method(): string
    {
        return $this->method;
    }

    public function pattern(): string
    {
        return $this->pattern;
    }

    public function handler(): Closure|string
    {
        return $this->handler;
    }

    public function middlewareStack(): array
    {
        return $this->middleware;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function matches(string $method, string $uri): ?array
    {
        if (strtoupper($method) !== $this->method) {
            return null;
        }

        $regex = $this->compile($this->pattern);

        if (preg_match($regex, $uri, $matches) !== 1) {
            return null;
        }

        $parameters = [];
        foreach ($matches as $key => $value) {
            if (is_string($key) && $value !== '') {
                $parameters[$key] = $value;
            }
        }

        return $parameters;
    }

    protected function compile(string $pattern): string
    {
        $segments = preg_replace_callback(
            '#\{(\w+)(?::([^}]+))?\}#',
            fn (array $m): string => '(?<' . $m[1] . '>' . ($m[2] ?? '[^/]+') . ')',
            str_replace('.', '\.', $pattern)
        );

        return '#^' . $segments . '$#u';
    }
}
