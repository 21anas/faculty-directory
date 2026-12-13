<?php
declare(strict_types=1);

namespace App\Models;

/**
 * Design pattern: IMMUTABLE. Every property is readonly and set only in the
 * constructor; no method changes the object after it is created.
 * A department; belongs to exactly one university (BR-4). */
final class Department
{
    public function __construct(
        public readonly int $departmentId,
        public readonly int $universityId,
        public readonly string $name,
        public readonly string $universityName = '',
    ) {
    }

    public static function fromRow(array $row): self
    {
        return new self((int) $row['department_id'], (int) $row['university_id'], $row['name'], $row['university_name'] ?? '');
    }
}
