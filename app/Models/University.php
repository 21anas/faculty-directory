<?php
declare(strict_types=1);

namespace App\Models;

/** A university in the directory. */
final class University
{
    public function __construct(
        public readonly int $universityId,
        public readonly string $name,
    ) {
    }

    public static function fromRow(array $row): self
    {
        return new self((int) $row['university_id'], $row['name']);
    }
}
