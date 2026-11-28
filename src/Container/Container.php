<?php

declare(strict_types=1);

namespace Glow\Container;

use Closure;
use ReflectionClass;
use ReflectionNamedType;
use ReflectionParameter;
use RuntimeException;

class Container
{
    protected array $bindings = [];
    protected array $instances = [];
    protected array $aliases = [];

    public function bind(string $abstract, Closure|string|null $concrete = null, bool $shared = false): static
    {
        $abstract = $this->normalize($abstract);

        if ($concrete === null) {
            $concrete = $abstract;
        }

        $this->bindings[$abstract] = ['concrete' => $concrete, 'shared' => $shared];
        unset($this->instances[$abstract]);

        return $this;
    }

    public function singleton(string $abstract, Closure|string|null $concrete = null): static
    {
        return $this->bind($abstract, $concrete, true);
    }

    public function instance(string $abstract, mixed $object): static
    {
        $abstract = $this->normalize($abstract);
        $this->instances[$abstract] = $object;

        return $this;
    }

    public function alias(string $abstract, string $alias): static
    {
        $this->aliases[$this->normalize($alias)] = $this->normalize($abstract);

        return $this;
    }

    public function has(string $abstract): bool
    {
        $abstract = $this->normalize($abstract);

        return isset($this->bindings[$abstract]) || isset($this->instances[$abstract]) || class_exists($abstract);
    }

    public function make(string $abstract): mixed
    {
        $abstract = $this->normalize($abstract);

        if (isset($this->instances[$abstract])) {
            return $this->instances[$abstract];
        }

        $concrete = $this->bindings[$abstract]['concrete'] ?? $abstract;

        $object = $concrete instanceof Closure
            ? $concrete($this)
            : $this->build($concrete);

        if ($this->bindings[$abstract]['shared'] ?? false) {
            $this->instances[$abstract] = $object;
        }

        return $object;
    }

    public function call(callable|string $callback, array $parameters = []): mixed
    {
        if (is_string($callback) && str_contains($callback, '@')) {
            [$class, $method] = explode('@', $callback, 2);
            $callback = [$this->make($class), $method];
        }

        if ($callback instanceof Closure || (is_array($callback) && is_object($callback[0] ?? null))) {
            return $this->invokeCallable($callback, $parameters);
        }

        if (is_array($callback) && is_string($callback[0])) {
            $callback = [$this->make($callback[0]), $callback[1]];
        }

        return $this->invokeCallable($callback, $parameters);
    }

    public function extend(string $abstract, Closure $extender): void
    {
        $abstract = $this->normalize($abstract);
        $instance = $this->make($abstract);
        $this->instance($abstract, $extender($instance, $this) ?? $instance);
    }

    public function forget(string $abstract): void
    {
        $abstract = $this->normalize($abstract);
        unset($this->bindings[$abstract], $this->instances[$abstract]);
    }

    public function flush(): void
    {
        $this->bindings = [];
        $this->instances = [];
        $this->aliases = [];
    }

    protected function build(string $concrete): object
    {
        if (!class_exists($concrete)) {
            throw new RuntimeException("Container: class [{$concrete}] does not exist.");
        }

        $reflector = new ReflectionClass($concrete);

        if (!$reflector->isInstantiable()) {
            throw new RuntimeException("Container: class [{$concrete}] is not instantiable.");
        }

        $constructor = $reflector->getConstructor();

        if ($constructor === null) {
            return new $concrete();
        }

        $arguments = array_map(
            fn (ReflectionParameter $parameter) => $this->resolveParameter($parameter),
            $constructor->getParameters()
        );

        return $reflector->newInstanceArgs($arguments);
    }

    protected function resolveParameter(ReflectionParameter $parameter): mixed
    {
        $type = $parameter->getType();

        if ($type instanceof ReflectionNamedType && !$type->isBuiltin()) {
            return $this->make($type->getName());
        }

        if ($parameter->isDefaultValueAvailable()) {
            return $parameter->getDefaultValue();
        }

        throw new RuntimeException(
            "Container: unable to resolve parameter \${$parameter->getName()} of [{$context}]."
        );
    }

    protected function invokeCallable(callable $callback, array $parameters): mixed
    {
        if (is_array($callback)) {
            $reflector = new \ReflectionMethod($callback[0], $callback[1]);
        } else {
            $reflector = new \ReflectionFunction($callback instanceof Closure ? $callback : Closure::fromCallable($callback));
        }

        $arguments = [];
        foreach ($reflector->getParameters() as $index => $parameter) {
            $type = $parameter->getType();
            $name = $parameter->getName();

            if (array_key_exists($name, $parameters)) {
                $arguments[] = $parameters[$name];
            } elseif (array_key_exists($index, $parameters)) {
                $arguments[] = $parameters[$index];
            } elseif ($type instanceof ReflectionNamedType && !$type->isBuiltin() && $this->has($type->getName())) {
                $arguments[] = $this->make($type->getName());
            } elseif ($parameter->isDefaultValueAvailable()) {
                $arguments[] = $parameter->getDefaultValue();
            } else {
                throw new RuntimeException(
                    "Container: unable to resolve parameter \${$name} of callable."
                );
            }
        }

        if (is_array($callback)) {
            return $reflector->invokeArgs($callback[0], $arguments);
        }

        return $reflector->invokeArgs($arguments);
    }

    protected function normalize(string $abstract): string
    {
        while (isset($this->aliases[$abstract])) {
            $abstract = $this->aliases[$abstract];
        }

        return ltrim($abstract, '\\');
    }
}
