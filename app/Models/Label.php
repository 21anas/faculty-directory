<?php
declare(strict_types=1);

namespace App\Models;

/**
 * Design pattern: IMMUTABLE. Every property is readonly and set only in the
 * constructor; no method changes the object after it is created.
 *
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
