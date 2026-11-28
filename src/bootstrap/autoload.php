<?php

declare(strict_types=1);

if (file_exists(__DIR__ . '/../../vendor/autoload.php')) {
    require __DIR__ . '/../../vendor/autoload.php';

    return;
}

spl_autoload_register(static function (string $class): void {
    $prefixes = [
        'Glow\\' => __DIR__ . '/../../src/',
        'App\\' => __DIR__ . '/../../app/',
    ];

    foreach ($prefixes as $prefix => $directory) {
        if (str_starts_with($class, $prefix)) {
            $relative = str_replace('\\', '/', substr($class, strlen($prefix)));
            $file = rtrim($directory, '/') . '/' . $relative . '.php';

            if (is_file($file)) {
                require $file;
            }

            return;
        }
    }
});

require_once __DIR__ . '/../Support/helpers.php';
