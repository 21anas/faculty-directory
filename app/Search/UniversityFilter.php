<?php
declare(strict_types=1);

namespace App\Search;

/** Narrows the list to one university (FR-13). */
final class UniversityFilter implements SearchFilter
{
    public function appliesTo(SearchCriteria $criteria): bool
    {
        return $criteria->universityId !== null;
    }

    public function condition(SearchCriteria $criteria): array
    {
        return ['d.university_id = :university_id', ['university_id' => $criteria->universityId]];
    }
}
