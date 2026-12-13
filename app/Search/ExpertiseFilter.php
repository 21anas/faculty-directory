<?php
declare(strict_types=1);

namespace App\Search;

/** Faculty with the selected area of expertise (FR-08). */
final class ExpertiseFilter implements SearchFilter
{
    public function appliesTo(SearchCriteria $criteria): bool
    {
        return $criteria->expertiseId !== null;
    }

    public function condition(SearchCriteria $criteria): array
    {
        return ['EXISTS (SELECT 1 FROM faculty_expertise fe WHERE fe.faculty_id = f.faculty_id AND fe.expertise_id = :expertise_id)',
            ['expertise_id' => $criteria->expertiseId]];
    }
}
