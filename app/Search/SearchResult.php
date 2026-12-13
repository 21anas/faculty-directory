<?php
declare(strict_types=1);

namespace App\Search;

use App\Models\Faculty;

/** One page of search results plus the total count for pagination. */
final class SearchResult
{
    /** @param list<Faculty> $items */
    public function __construct(
        public readonly array $items,
        public readonly int $total,
        public readonly int $page,
        public readonly int $pageSize,
    ) {
    }

    public function pages(): int
    {
        return max(1, (int) ceil($this->total / $this->pageSize));
    }
}
