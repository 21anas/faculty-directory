<?php
declare(strict_types=1);

namespace App\Models;

/** A department; belongs to exactly one university (BR-4). */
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
