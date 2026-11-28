<?php

declare(strict_types=1);

namespace Glow\Support;

class Dotenv
{
    public static function load(string $path): array
    {
        $variables = [];

        if (!is_file($path)) {
            return $variables;
        }

        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];

        foreach ($lines as $line) {
            $line = trim($line);

            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }

            if (!str_contains($line, '=')) {
                continue;
            }

            [$name, $value] = explode('=', $line, 2);

            $name = trim($name);
            $value = trim($value);

            if ($value !== '' && ($value[0] === '"' || $value[0] === "'")) {
                $value = trim($value, "\"'");
            }

            if ($name !== '') {
                $variables[$name] = $value;
                $_ENV[$name] = $value;
                putenv("{$name}={$value}");
            }
        }

        return $variables;
    }
}
