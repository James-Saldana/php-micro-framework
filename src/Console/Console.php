<?php

declare(strict_types=1);

namespace Glow\Console;

use Glow\Container\Container;
use RuntimeException;

class Console
{
    protected array $commands = [];

    public function __construct(protected Container $container)
    {
    }

    public function add(Command|string $command): static
    {
        if (is_string($command)) {
            $command = $this->container->make($command);
        }

        $this->commands[$command->name()] = $command;

        return $this;
    }

    public function commands(): array
    {
        return $this->commands;
    }

    public function run(array $argv): int
    {
        array_shift($argv);

        $name = $argv[0] ?? null;

        if ($name === null || $name === 'help' || $name === 'list') {
            $this->printHelp();

            return 0;
        }

        if (!isset($this->commands[$name])) {
            $this->printHelp();

            return 1;
        }

        $command = $this->commands[$name];

        return $command->handle(array_slice($argv, 1));
    }

    protected function printHelp(): void
    {
        echo "Glow console\n\nAvailable commands:\n";

        foreach ($this->commands as $command) {
            echo sprintf("  %-20s %s\n", $command->signature(), $command->description());
        }
    }
}
