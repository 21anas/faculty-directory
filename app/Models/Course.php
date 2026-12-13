<?php
declare(strict_types=1);

namespace App\Models;

/**
 * Design pattern: IMMUTABLE. Every property is readonly and set only in the
 * constructor; no method changes the object after it is created.
 * A course offered by exactly one university (BR-4). */
final class Course
{
    public function __construct(
        public readonly int $courseId,
        public readonly int $universityId,
        public readonly string $courseCode,
        public readonly string $name,
        public readonly string $universityName = '',
    ) {
    }

    public static function fromRow(array $row): self
    {
        return new self((int) $row['course_id'], (int) $row['university_id'], $row['course_code'], $row['name'], $row['university_name'] ?? '');
    }

    public function label(): string
    {
        return $this->courseCode . ' - ' . $this->name;
    }
}
