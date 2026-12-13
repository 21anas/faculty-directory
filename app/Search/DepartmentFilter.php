<?php
declare(strict_types=1);

namespace App\Search;

/** Filters by department (FR-06). */
final class DepartmentFilter implements SearchFilter
{
    public function appliesTo(SearchCriteria $criteria): bool
    {
        return $criteria->departmentId !== null;
    }

    public function condition(SearchCriteria $criteria): array
    {
        return ['f.department_id = :department_id', ['department_id' => $criteria->departmentId]];
    }
}
