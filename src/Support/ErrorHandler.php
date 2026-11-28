<?php

declare(strict_types=1);

namespace Glow\Support;

use Glow\Http\Response;
use Throwable;

class ErrorHandler
{
    public function __construct(
        protected Logger $logger,
        protected bool $debug = false,
    ) {
    }

    public function register(): void
    {
        set_exception_handler(fn (Throwable $exception): void => $this->render($exception)->send());
        set_error_handler(function (int $level, string $message, string $file = '', int $line = 0): bool {
            if (!(error_reporting() & $level)) {
                return false;
            }

            throw new \ErrorException($message, 0, $level, $file, $line);
        });
    }

    public function render(Throwable $exception): Response
    {
        $this->logger->error($exception->getMessage(), [
            'type' => get_class($exception),
            'file' => $exception->getFile(),
            'line' => $exception->getLine(),
        ]);

        if ($this->debug) {
            return Response::html($this->renderDebugPage($exception), 500);
        }

        return Response::html('<h1>Internal Server Error</h1>', 500);
    }

    protected function renderDebugPage(Throwable $exception): string
    {
        $class = htmlspecialchars(get_class($exception), ENT_QUOTES, 'UTF-8');
        $message = htmlspecialchars($exception->getMessage(), ENT_QUOTES, 'UTF-8');
        $file = htmlspecialchars($exception->getFile(), ENT_QUOTES, 'UTF-8');

        $trace = htmlspecialchars($exception->getTraceAsString(), ENT_QUOTES, 'UTF-8');

        return <<<HTML
<!DOCTYPE html>
<html>
<head><title>{$class}</title></head>
<body style="font-family: sans-serif; padding: 2rem;">
    <h1>{$class}</h1>
    <p>{$message}</p>
    <p>at {$file}:{$exception->getLine()}</p>
    <pre>{$trace}</pre>
</body>
</html>
HTML;
    }
}
