<?php

declare(strict_types=1);

namespace Glow\Validation;

use Glow\Database\Connection;
use RuntimeException;

class Validator
{
    protected array $errors = [];
    protected array $validated = [];

    public function __construct(protected ?Connection $connection = null)
    {
    }

    public function validate(array $data, array $rules): array
    {
        $this->errors = [];
        $this->validated = [];

        foreach ($rules as $field => $ruleSet) {
            $ruleSet = is_array($ruleSet) ? $ruleSet : explode('|', $ruleSet);
            $value = $data[$field] ?? null;
            $isNullable = in_array('nullable', $ruleSet, true);

            if ($isNullable && ($value === null || $value === '')) {
                $this->validated[$field] = null;

                continue;
            }

            foreach ($this->applicableRules($ruleSet) as $rule) {
                [$name, $parameter] = $this->parseRule($rule);

                if (!$this->passes($name, $parameter, $field, $value, $data)) {
                    $this->errors[$field][] = $this->message($name, $field, $parameter);

                    break;
                }
            }

            if (!array_key_exists($field, $this->errors)) {
                $this->validated[$field] = $value;
            }
        }

        if ($this->fails()) {
            throw new ValidationException($this->errors);
        }

        return $this->validated;
    }

    public function check(array $data, array $rules): bool
    {
        try {
            $this->validate($data, $rules);
        } catch (ValidationException) {
        }

        return !$this->fails();
    }

    public function fails(): bool
    {
        return $this->errors !== [];
    }

    public function errors(): array
    {
        return $this->errors;
    }

    protected function passes(string $rule, ?string $parameter, string $field, mixed $value, array $data): bool
    {
        return match ($rule) {
            'required' => $value !== null && trim((string) $value) !== '',
            'email' => filter_var((string) $value, FILTER_VALIDATE_EMAIL) !== false,
            'numeric' => is_numeric($value),
            'integer' => filter_var($value, FILTER_VALIDATE_INT) !== false,
            'min' => $this->validateMin($value, (int) $parameter),
            'max' => $this->validateMax($value, (int) $parameter),
            'in' => in_array((string) $value, explode(',', (string) $parameter), true),
            'confirmed' => (string) $value === (string) ($data[$field . '_confirmation'] ?? null),
            'alpha_dash' => preg_match('/^[\pL\pN_-]+$/u', (string) $value) === 1,
            'unique' => $this->validateUnique($field, $value, $parameter),
            default => throw new RuntimeException("Validator: unknown rule [{$rule}]."),
        };
    }

    protected function validateMin(mixed $value, int $min): bool
    {
        return is_numeric($value) ? $value >= $min : mb_strlen(trim((string) $value)) >= $min;
    }

    protected function validateMax(mixed $value, int $max): bool
    {
        return is_numeric($value) ? $value <= $max : mb_strlen(trim((string) $value)) <= $max;
    }

    protected function validateUnique(string $field, mixed $value, ?string $parameter): bool
    {
        if ($this->connection === null) {
            throw new RuntimeException('Validator: unique rule requires a database connection.');
        }

        if ($parameter === null) {
            throw new RuntimeException('Validator: unique rule requires a table name, e.g. unique:users.');
        }

        [$table, $column] = array_pad(explode(',', $parameter), 2, null);

        $column = $column ?: $field;

        return $this->connection->table($table)->where($column, '=', $value)->first() === null;
    }

    protected function applicableRules(array $ruleSet): array
    {
        return array_values(array_filter(
            $ruleSet,
            fn (string $rule): bool => $rule !== 'nullable',
        ));
    }

    protected function parseRule(string $rule): array
    {
        if (!str_contains($rule, ':')) {
            return [$rule, null];
        }

        return array_pad(explode(':', $rule, 2), 2, null);
    }

    protected function message(string $rule, string $field, ?string $parameter): string
    {
        return match ($rule) {
            'required' => "The {$field} field is required.",
            'email' => "The {$field} field must be a valid email address.",
            'numeric' => "The {$field} field must be numeric.",
            'integer' => "The {$field} field must be an integer.",
            'min' => "The {$field} field must be at least {$parameter}.",
            'max' => "The {$field} field may not be greater than {$parameter}.",
            'in' => "The {$field} field is invalid.",
            'confirmed' => "The {$field} confirmation does not match.",
            'alpha_dash' => "The {$field} field may only contain letters, numbers, dashes and underscores.",
            'unique' => "The {$field} has already been taken.",
            default => "The {$field} field is invalid.",
        };
    }
}
