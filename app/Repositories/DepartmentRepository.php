<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Models\Department;

final class DepartmentRepository extends Repository
{
    private const SELECT = 'SELECT d.*, u.name AS university_name FROM department d JOIN university u ON u.university_id = d.university_id';

    /** @return list<Department> */
    public function findAll(?int $universityId = null): array
    {
        $sql = self::SELECT . ($universityId ? ' WHERE d.university_id = :u' : '') . ' ORDER BY u.name, d.name';
        return array_map([Department::class, 'fromRow'], $this->fetchAll($sql, $universityId ? ['u' => $universityId] : []));
    }

    public function findAllWithCounts(): array
    {
        return $this->fetchAll(
            'SELECT d.department_id, d.name, u.name AS university_name,
                (SELECT COUNT(*) FROM faculty f WHERE f.department_id = d.department_id) AS faculty
             FROM department d JOIN university u ON u.university_id = d.university_id
             ORDER BY u.name, d.name'
        );
    }

    public function findById(int $id): ?Department
    {
        $row = $this->fetchOne(self::SELECT . ' WHERE d.department_id = :id', ['id' => $id]);
        return $row ? Department::fromRow($row) : null;
    }

    public function nameExists(int $universityId, string $name, ?int $exceptId = null): bool
    {
        return $this->scalar('SELECT COUNT(*) FROM department WHERE university_id = :u AND name = :n AND department_id <> :id',
            ['u' => $universityId, 'n' => $name, 'id' => $exceptId ?? 0]) > 0;
    }

    public function create(int $universityId, string $name): int
    {
        $this->execute('INSERT INTO department (university_id, name) VALUES (:u, :n)', ['u' => $universityId, 'n' => $name]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, int $universityId, string $name): void
    {
        $this->execute('UPDATE department SET university_id = :u, name = :n WHERE department_id = :id',
            ['u' => $universityId, 'n' => $name, 'id' => $id]);
    }

    public function facultyCount(int $id): int
    {
        return $this->scalar('SELECT COUNT(*) FROM faculty WHERE department_id = :id', ['id' => $id]);
    }

    public function delete(int $id): void
    {
        $this->execute('DELETE FROM department WHERE department_id = :id', ['id' => $id]);
    }

    public function count(): int
    {
        return $this->scalar('SELECT COUNT(*) FROM department');
    }
}
