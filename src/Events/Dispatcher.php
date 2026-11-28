<?php

declare(strict_types=1);

namespace Glow\Events;

class Dispatcher
{
    protected array $listeners = [];

    public function listen(string|array $events, callable $listener): void
    {
        foreach ((array) $events as $event) {
            $this->listeners[$event][] = $listener;
        }
    }

    public function dispatch(object|string $event, mixed $payload = null): array
    {
        $name = is_object($event) ? get_class($event) : $event;
        $payload = $payload ?? $event;

        $responses = [];

        foreach ($this->matchingListeners($name) as $listener) {
            $responses[] = $listener($payload);
        }

        return $responses;
    }

    public function listeners(string $eventName): array
    {
        return $this->matchingListeners($eventName);
    }

    public function forget(string $event): void
    {
        unset($this->listeners[$event]);
    }

    public function flush(): void
    {
        $this->listeners = [];
    }

    protected function matchingListeners(string $name): array
    {
        $listeners = [];

        foreach ($this->listeners as $pattern => $registered) {
            if ($pattern === $name || fnmatch($pattern, $name)) {
                $listeners = array_merge($listeners, $registered);
            }
        }

        return $listeners;
    }
}
