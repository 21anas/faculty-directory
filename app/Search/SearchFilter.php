<?php
declare(strict_types=1);

namespace App\Search;

/**
 * Common interface of the search filters (polymorphism).
 * Each filter knows how to turn one search criterion into a SQL condition.
 * The repository combines the active filters with AND (resolves TBD-2), so a new
 * criterion is added by writing one new class, without changing the repository.
 */
interface SearchFilter
{
    public function appliesTo(SearchCriteria $criteria): bool;

    /** @return array{0:string,1:array<string,mixed>} SQL condition and its named parameters */
    public function condition(SearchCriteria $criteria): array;
}
