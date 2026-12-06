<?php

declare(strict_types=1);

namespace App\Core;

final class Validator
{
    private array $data;
    private array $errors = [];

    public function __construct(array $data)
    {
        $this->data = $data;
    }

    private function value(string $field): mixed
    {
        return $this->data[$field] ?? null;
    }

    private function label(string $field, ?string $label = null): string
    {
        if ($label) {
            return $label;
        }
        return ucwords(str_replace(['_', '-'], ' ', $field));
    }

    private function fail(string $field, string $message): void
    {
        if (!isset($this->errors[$field])) {
            $this->errors[$field] = $message;
        }
    }

    public function required(string $field, ?string $label = null): self
    {
        $value = $this->value($field);
        if ($value === null || (is_string($value) && trim($value) === '') || (is_array($value) && $value === [])) {
            $this->fail($field, $this->label($field, $label) . ' is required.');
        }
        return $this;
    }

    public function max(string $field, int $max, ?string $label = null): self
    {
        $value = $this->value($field);
        if (is_string($value) && mb_strlen(trim($value)) > $max) {
            $this->fail($field, $this->label($field, $label) . " must be {$max} characters or fewer.");
        }
        return $this;
    }

    public function min(string $field, int $min, ?string $label = null): self
    {
        $value = $this->value($field);
        if (is_string($value) && trim($value) !== '' && mb_strlen(trim($value)) < $min) {
            $this->fail($field, $this->label($field, $label) . " must be at least {$min} characters.");
        }
        return $this;
    }

    public function email(string $field, ?string $label = null): self
    {
        $value = $this->value($field);
        if (is_string($value) && trim($value) !== '' && !filter_var(trim($value), FILTER_VALIDATE_EMAIL)) {
            $this->fail($field, $this->label($field, $label) . ' must be a valid email address.');
        }
        return $this;
    }

    public function integer(string $field, ?string $label = null): self
    {
        $value = $this->value($field);
        if ($value !== null && $value !== '' && filter_var($value, FILTER_VALIDATE_INT) === false) {
            $this->fail($field, $this->label($field, $label) . ' must be a whole number.');
        }
        return $this;
    }

    public function numeric(string $field, ?string $label = null): self
    {
        $value = $this->value($field);
        if ($value !== null && $value !== '' && !is_numeric($value)) {
            $this->fail($field, $this->label($field, $label) . ' must be a number.');
        }
        return $this;
    }

    public function minValue(string $field, float $min, ?string $label = null): self
    {
        $value = $this->value($field);
        if ($value !== null && $value !== '' && is_numeric($value) && (float) $value < $min) {
            $this->fail($field, $this->label($field, $label) . " must be at least {$min}.");
        }
        return $this;
    }

    public function maxValue(string $field, float $max, ?string $label = null): self
    {
        $value = $this->value($field);
        if ($value !== null && $value !== '' && is_numeric($value) && (float) $value > $max) {
            $this->fail($field, $this->label($field, $label) . " must not exceed {$max}.");
        }
        return $this;
    }

    public function date(string $field, ?string $label = null): self
    {
        $value = $this->value($field);
        if (is_string($value) && trim($value) !== '') {
            $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
            if (!$date || $date->format('Y-m-d') !== $value) {
                $this->fail($field, $this->label($field, $label) . ' must be a valid date.');
            }
        }
        return $this;
    }

    public function datetime(string $field, ?string $label = null): self
    {
        $value = $this->value($field);
        if (is_string($value) && trim($value) !== '') {
            $normalized = str_replace('T', ' ', $value);
            $date = \DateTimeImmutable::createFromFormat('!Y-m-d H:i', $normalized);
            if (!$date && strlen($normalized) === 19) {
                $date = \DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $normalized);
            }
            if (!$date) {
                $this->fail($field, $this->label($field, $label) . ' must be a valid date and time.');
            }
        }
        return $this;
    }

    public function in(string $field, array $allowed, ?string $label = null): self
    {
        $value = $this->value($field);
        if ($value !== null && $value !== '' && !in_array((string) $value, array_map('strval', $allowed), true)) {
            $this->fail($field, $this->label($field, $label) . ' has an invalid value.');
        }
        return $this;
    }

    public function confirmed(string $field, string $confirmationField, ?string $label = null): self
    {
        if ((string) $this->value($field) !== (string) $this->value($confirmationField)) {
            $this->fail($confirmationField, $this->label($field, $label) . ' confirmation does not match.');
        }
        return $this;
    }

    public function password(string $field, int $min = 8, ?string $label = null): self
    {
        $value = (string) $this->value($field);
        if ($value !== '' && strlen($value) < $min) {
            $this->fail($field, $this->label($field, $label) . " must be at least {$min} characters.");
        }
        return $this;
    }

    public function custom(string $field, bool $condition, string $message): self
    {
        if (!$condition) {
            $this->fail($field, $message);
        }
        return $this;
    }

    public function add(string $field, string $message): self
    {
        $this->fail($field, $message);
        return $this;
    }

    public function fails(): bool
    {
        return $this->errors !== [];
    }

    public function valid(): bool
    {
        return $this->errors === [];
    }

    public function errors(): array
    {
        return $this->errors;
    }

    public function first(?string $field = null): ?string
    {
        if ($field !== null) {
            return $this->errors[$field] ?? null;
        }
        return $this->errors === [] ? null : reset($this->errors);
    }
}
