<?php
declare(strict_types=1);

namespace App\Models;

/**
 * A named tag linked to faculty members.
 * ExpertiseArea and ProfessionalInterest are the two kinds of label.
 */
abstract class Label
{
    public function __construct(
        public readonly int $id,
        public readonly string $name,
    ) {
    }
}
