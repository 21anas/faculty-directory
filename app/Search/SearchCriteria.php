<?php
declare(strict_types=1);

namespace App\Search;

/** What the visitor typed and selected on the directory page. */
final class SearchCriteria
{
    public function __construct(
        public readonly string $name = '',
        public readonly ?int $universityId = null,
        public readonly ?int $departmentId = null,
        public readonly ?int $courseId = null,
        public readonly ?int $expertiseId = null,
        public readonly ?int $interestId = null,
        public readonly int $page = 1,
    ) {
    }

    public static function fromQuery(array $q): self
    {
        $id = static fn (string $k): ?int => isset($q[$k]) && ctype_digit((string) $q[$k]) && (int) $q[$k] > 0 ? (int) $q[$k] : null;
        $page = isset($q['page']) && ctype_digit((string) $q['page']) ? max(1, (int) $q['page']) : 1;
        return new self(
            trim((string) ($q['q'] ?? '')),
            $id('university'),
            $id('department'),
            $id('course'),
            $id('expertise'),
            $id('interest'),
            $page,
        );
    }

    public function isEmpty(): bool
    {
        return $this->name === '' && $this->universityId === null && $this->departmentId === null
            && $this->courseId === null && $this->expertiseId === null && $this->interestId === null;
    }

    /** Query string for pagination links. */
    public function toQuery(int $page): array
    {
        return array_filter([
            'q' => $this->name, 'university' => $this->universityId, 'department' => $this->departmentId,
            'course' => $this->courseId, 'expertise' => $this->expertiseId, 'interest' => $this->interestId,
            'page' => $page > 1 ? $page : null,
        ], fn ($v) => $v !== null && $v !== '');
    }
}
