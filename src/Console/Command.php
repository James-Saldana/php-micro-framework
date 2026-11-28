<?php

declare(strict_types=1);

namespace Glow\Console;

abstract class Command
{
    protected string $signature = '';

    protected string $description = '';

    abstract public function handle(array $arguments): int;

    public function name(): string
    {
        $parts = explode(' ', trim($this->signature));

        return $parts[0] ?: static::class;
    }

    public function signature(): string
    {
        return $this->signature;
    }

    public function description(): string
    {
        return $this->description;
    }

    protected function info(string $message): void
    {
        echo $message . PHP_EOL;
    }
}
