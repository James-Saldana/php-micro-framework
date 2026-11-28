<?php

declare(strict_types=1);

namespace Glow\View;

use RuntimeException;

class View
{
    protected array $shared = [];
    protected array $extensions = ['php', 'phtml'];

    public function __construct(protected string $path)
    {
    }

    public function share(string $key, mixed $value): static
    {
        $this->shared[$key] = $value;

        return $this;
    }

    public function addExtension(string $extension): static
    {
        array_unshift($this->extensions, $extension);

        return $this;
    }

    public function render(string $template, array $data = []): string
    {
        $file = $this->resolve($template);

        if (!is_file($file)) {
            throw new RuntimeException("View: template [{$template}] not found at [{$file}].");
        }

        $data = array_merge($this->shared, $data);

        $render = static function (string $__file, array $__data): string {
            extract($__data, EXTR_SKIP);
            ob_start();
            include $__file;

            return (string) ob_get_clean();
        };

        return $render($file, $data);
    }

    public function exists(string $template): bool
    {
        return is_file($this->resolve($template));
    }

    protected function resolve(string $template): string
    {
        $template = str_replace('.', '/', $template);

        foreach ($this->extensions as $extension) {
            $file = rtrim($this->path, '/') . '/' . $template . '.' . $extension;
            if (is_file($file)) {
                return $file;
            }
        }

        return rtrim($this->path, '/') . '/' . $template . '.php';
    }
}
