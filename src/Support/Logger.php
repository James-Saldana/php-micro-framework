<?php

declare(strict_types=1);

namespace Glow\Support;

use RuntimeException;

class Logger
{
    public const DEBUG = 'debug';
    public const INFO = 'info';
    public const WARNING = 'warning';
    public const ERROR = 'error';

    protected string $filepath;

    public function __construct(
        protected string $path,
        protected string $channel = 'glow',
    ) {
        $this->filepath = rtrim($path, '/') . '/app-' . date('Y-m-d') . '.log';
    }

    public function debug(string $message, array $context = []): void
    {
        $this->log(self::DEBUG, $message, $context);
    }

    public function info(string $message, array $context = []): void
    {
        $this->log(self::INFO, $message, $context);
    }

    public function warning(string $message, array $context = []): void
    {
        $this->log(self::WARNING, $message, $context);
    }

    public function error(string $message, array $context = []): void
    {
        $this->log(self::ERROR, $message, $context);
    }

    public function log(string $level, string $message, array $context = []): void
    {
        $directory = rtrim($this->path, '/');

        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new RuntimeException("Logger: cannot create directory [{$directory}].");
        }

        $line = sprintf(
            "[%s] %s.%s: %s %s\n",
            date('Y-m-d H:i:s'),
            $this->channel,
            strtoupper($level),
            $message,
            $context !== [] ? json_encode($context, JSON_UNESCAPED_SLASHES) : '',
        );

        file_put_contents($this->filepath, $line, FILE_APPEND | LOCK_EX);
    }

    public function filepath(): string
    {
        return $this->filepath;
    }
}
