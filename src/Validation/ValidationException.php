<?php

declare(strict_types=1);

namespace Glow\Validation;

use RuntimeException;

class ValidationException extends RuntimeException
{
    public function __construct(protected array $errors)
    {
        parent::__construct('The given data was invalid.');
    }

    public function errors(): array
    {
        return $this->errors;
    }
}
