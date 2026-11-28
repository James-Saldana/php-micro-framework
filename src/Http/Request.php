<?php

declare(strict_types=1);

namespace Glow\Http;

class Request
{
    public function __construct(
        protected string $method,
        protected string $uri,
        protected array $query = [],
        protected array $body = [],
        protected array $headers = [],
        protected array $attributes = [],
        protected array $cookies = [],
        protected ?string $ip = null,
    ) {
    }

    public static function capture(): static
    {
        $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

        $body = $_POST;
        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
        if (stripos($contentType, 'application/json') !== false) {
            $raw = file_get_contents('php://input');
            $decoded = json_decode($raw ?: '[]', true);
            if (is_array($decoded)) {
                $body = array_merge($body, $decoded);
            }
        }

        $headers = [];
        foreach ($_SERVER as $key => $value) {
            if (str_starts_with($key, 'HTTP_')) {
                $name = strtolower(str_replace('_', '-', substr($key, 5)));
                $headers[$name] = $value;
            }
        }
        if (isset($_SERVER['CONTENT_TYPE'])) {
            $headers['content-type'] = $_SERVER['CONTENT_TYPE'];
        }

        return new static(
            strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET'),
            '/' . ltrim((string) $uri, '/'),
            $_GET,
            $body,
            $headers,
            [],
            $_COOKIE,
            $_SERVER['REMOTE_ADDR'] ?? null,
        );
    }

    public static function create(string $method, string $uri, array $query = [], array $body = []): static
    {
        return new static(strtoupper($method), '/' . ltrim($uri, '/'), $query, $body);
    }

    public function method(): string
    {
        return $this->method;
    }

    public function uri(): string
    {
        return $this->uri;
    }

    public function path(): string
    {
        return $this->uri;
    }

    public function isMethod(string $method): bool
    {
        return $this->method === strtoupper($method);
    }

    public function query(?string $key = null, mixed $default = null): mixed
    {
        if ($key === null) {
            return $this->query;
        }

        return $this->query[$key] ?? $default;
    }

    public function input(?string $key = null, mixed $default = null): mixed
    {
        $source = array_merge($this->query, $this->body);

        if ($key === null) {
            return $source;
        }

        return $source[$key] ?? $default;
    }

    public function only(array $keys): array
    {
        $source = array_merge($this->query, $this->body);

        return array_intersect_key($source, array_flip($keys));
    }

    public function header(string $name, mixed $default = null): mixed
    {
        return $this->headers[strtolower($name)] ?? $default;
    }

    public function headers(): array
    {
        return $this->headers;
    }

    public function cookie(string $name, mixed $default = null): mixed
    {
        return $this->cookies[$name] ?? $default;
    }

    public function ip(): ?string
    {
        return $this->ip;
    }

    public function attribute(string $key, mixed $default = null): mixed
    {
        return $this->attributes[$key] ?? $default;
    }

    public function setAttribute(string $key, mixed $value): static
    {
        $this->attributes[$key] = $value;

        return $this;
    }

    public function routeParameters(): array
    {
        return $this->attributes['_route_params'] ?? [];
    }

    public function setRouteParameters(array $parameters): static
    {
        $this->attributes['_route_params'] = $parameters;

        return $this;
    }

    public function expectsJson(): bool
    {
        return str_contains((string) $this->header('accept'), 'application/json')
            || str_contains((string) $this->header('content-type'), 'application/json');
    }
}
