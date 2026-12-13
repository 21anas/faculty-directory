<?php
declare(strict_types=1);

namespace App\Core;

/** Collects field errors; services use it before any write (FR-25). */
final class Validator
{
    /** @var array<string,string> */
    private array $errors = [];

    public function required(string $field, mixed $value, string $label): self
    {
        if ($value === null || (is_string($value) && trim($value) === '') || $value === 0) {
            $this->errors[$field] ??= "$label is required.";
        }
        return $this;
    }

    public function maxLength(string $field, ?string $value, int $max, string $label): self
    {
        if ($value !== null && mb_strlen($value) > $max) {
            $this->errors[$field] ??= "$label must be at most $max characters.";
        }
        return $this;
    }

    public function email(string $field, ?string $value): self
    {
        if ($value !== null && $value !== '' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
            $this->errors[$field] ??= 'Enter a valid email address, for example name@university.edu.';
        }
        return $this;
    }

    public function add(string $field, string $message): self
    {
        $this->errors[$field] ??= $message;
        return $this;
    }

    public function fails(): bool
    {
        return $this->errors !== [];
    }

    /** @return array<string,string> */
    public function errors(): array
    {
        return $this->errors;
    }
}
