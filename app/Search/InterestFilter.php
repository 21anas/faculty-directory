<?php
declare(strict_types=1);

namespace App\Search;

/** Faculty with the selected professional interest (FR-09). */
final class InterestFilter implements SearchFilter
{
    public function appliesTo(SearchCriteria $criteria): bool
    {
        return $criteria->interestId !== null;
    }

    public function condition(SearchCriteria $criteria): array
    {
        return ['EXISTS (SELECT 1 FROM faculty_interest fi WHERE fi.faculty_id = f.faculty_id AND fi.interest_id = :interest_id)',
            ['interest_id' => $criteria->interestId]];
    }
}
