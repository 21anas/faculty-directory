<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Models\ExpertiseArea;
use App\Models\Label;
use App\Models\ProfessionalInterest;
use InvalidArgumentException;
use PDO;

/**
 * Stores the two label lists: areas of expertise and professional interests.
 * The kind decides the table; table and column names come from this fixed map,
 * never from user input.
 */
final class LabelRepository extends Repository
{
    public const EXPERTISE = 'expertise';
    public const INTEREST = 'interest';

    private const MAP = [
        self::EXPERTISE => ['table' => 'expertise_area', 'id' => 'expertise_id', 'junction' => 'faculty_expertise', 'class' => ExpertiseArea::class],
        self::INTEREST  => ['table' => 'professional_interest', 'id' => 'interest_id', 'junction' => 'faculty_interest', 'class' => ProfessionalInterest::class],
    ];

    private array $m;

    public function __construct(private readonly string $kind, ?PDO $db = null)
    {
        if (!isset(self::MAP[$kind])) {
            throw new InvalidArgumentException("Unknown label kind: $kind");
        }
        $this->m = self::MAP[$kind];
        parent::__construct($db);
    }

    public function kind(): string
    {
        return $this->kind;
    }

    /** @return list<Label> */
    public function findAll(): array
    {
        return array_map(fn ($r) => $this->make($r), $this->fetchAll("SELECT {$this->m['id']} AS id, name FROM {$this->m['table']} ORDER BY name"));
    }

    public function findAllWithCounts(): array
    {
        return $this->fetchAll(
            "SELECT l.{$this->m['id']} AS id, l.name,
                (SELECT COUNT(*) FROM {$this->m['junction']} j WHERE j.{$this->m['id']} = l.{$this->m['id']}) AS faculty
             FROM {$this->m['table']} l ORDER BY l.name"
        );
    }

    public function findById(int $id): ?Label
    {
        $row = $this->fetchOne("SELECT {$this->m['id']} AS id, name FROM {$this->m['table']} WHERE {$this->m['id']} = :id", ['id' => $id]);
        return $row ? $this->make($row) : null;
    }

    /** @param list<int> $ids  @return list<int> ids that do not exist */
    public function missingIds(array $ids): array
    {
        if ($ids === []) {
            return [];
        }
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $this->db->prepare("SELECT {$this->m['id']} FROM {$this->m['table']} WHERE {$this->m['id']} IN ($placeholders)");
        $stmt->execute($ids);
        return array_values(array_diff($ids, array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN))));
    }

    public function nameExists(string $name, ?int $exceptId = null): bool
    {
        return $this->scalar("SELECT COUNT(*) FROM {$this->m['table']} WHERE name = :n AND {$this->m['id']} <> :id",
            ['n' => $name, 'id' => $exceptId ?? 0]) > 0;
    }

    public function create(string $name): int
    {
        $this->execute("INSERT INTO {$this->m['table']} (name) VALUES (:n)", ['n' => $name]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, string $name): void
    {
        $this->execute("UPDATE {$this->m['table']} SET name = :n WHERE {$this->m['id']} = :id", ['n' => $name, 'id' => $id]);
    }

    public function usageCount(int $id): int
    {
        return $this->scalar("SELECT COUNT(*) FROM {$this->m['junction']} WHERE {$this->m['id']} = :id", ['id' => $id]);
    }

    public function delete(int $id): void
    {
        $this->execute("DELETE FROM {$this->m['table']} WHERE {$this->m['id']} = :id", ['id' => $id]);
    }

    public function count(): int
    {
        return $this->scalar("SELECT COUNT(*) FROM {$this->m['table']}");
    }

    private function make(array $row): Label
    {
        $class = $this->m['class'];
        return new $class((int) $row['id'], $row['name']);
    }
}
