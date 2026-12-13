<?php
declare(strict_types=1);

namespace App\Models;

/**
 * Design pattern: IMMUTABLE. Every property is readonly and set only in the
 * constructor; no method changes the object after it is created.
 * A faculty or staff member with the department and the linked courses and labels. */
final class Faculty
{
    /**
     * @param list<Course> $courses
     * @param list<ExpertiseArea> $expertise
     * @param list<ProfessionalInterest> $interests
     */
    public function __construct(
        public readonly ?int $facultyId,
        public readonly int $departmentId,
        public readonly string $name,
        public readonly ?string $title,
        public readonly ?string $email,
        public readonly ?string $biography,
        public readonly bool $published,
        public readonly string $departmentName = '',
        public readonly int $universityId = 0,
        public readonly string $universityName = '',
        public readonly array $courses = [],
        public readonly array $expertise = [],
        public readonly array $interests = [],
    ) {
    }

    public static function fromRow(array $row, array $courses = [], array $expertise = [], array $interests = []): self
    {
        return new self(
            (int) $row['faculty_id'],
            (int) $row['department_id'],
            $row['name'],
            $row['title'],
            $row['email'],
            $row['biography'],
            (bool) $row['published'],
            $row['department_name'] ?? '',
            (int) ($row['university_id'] ?? 0),
            $row['university_name'] ?? '',
            $courses,
            $expertise,
            $interests,
        );
    }

    /** Initials for the avatar circle on cards and the profile page. */
    public function initials(): string
    {
        $parts = preg_split('/\s+/', trim(preg_replace('/^(Dr|Eng|Prof)\.?\s+/i', '', $this->name)));
        $first = mb_substr($parts[0] ?? '', 0, 1);
        $last = count($parts) > 1 ? mb_substr(end($parts), 0, 1) : '';
        return mb_strtoupper($first . $last);
    }
}
