<?php
declare(strict_types=1);

namespace App\Search;

/** Matches part of the faculty member's name (FR-06). */
final class NameFilter implements SearchFilter
{
    public function appliesTo(SearchCriteria $criteria): bool
    {
        return $criteria->name !== '';
    }

    public function condition(SearchCriteria $criteria): array
    {
        $escaped = addcslashes($criteria->name, '%_\\');
        return ['f.name LIKE :name', ['name' => '%' . $escaped . '%']];
    }
}
