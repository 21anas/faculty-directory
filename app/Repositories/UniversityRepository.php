<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Models\University;

final class UniversityRepository extends Repository
{
    /** @return list<University> */
    public function findAll(): array
    {
        return array_map([University::class, 'fromRow'], $this->fetchAll('SELECT * FROM university ORDER BY name'));
    }

    /** University list with the number of departments, courses and faculty. */
    public function findAllWithCounts(): array
    {
        return $this->fetchAll(
            'SELECT u.university_id, u.name,
                (SELECT COUNT(*) FROM department d WHERE d.university_id = u.university_id) AS departments,
                (SELECT COUNT(*) FROM course c WHERE c.university_id = u.university_id) AS courses,
                (SELECT COUNT(*) FROM faculty f JOIN department d ON d.department_id = f.department_id
                   WHERE d.university_id = u.university_id) AS faculty
             FROM university u ORDER BY u.name'
        );
    }

    public function findById(int $id): ?University
    {
        $row = $this->fetchOne('SELECT * FROM university WHERE university_id = :id', ['id' => $id]);
        return $row ? University::fromRow($row) : null;
    }

    public function nameExists(string $name, ?int $exceptId = null): bool
    {
        return $this->scalar('SELECT COUNT(*) FROM university WHERE name = :n AND university_id <> :id',
            ['n' => $name, 'id' => $exceptId ?? 0]) > 0;
    }

    public function create(string $name): int
    {
        $this->execute('INSERT INTO university (name) VALUES (:n)', ['n' => $name]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, string $name): void
    {
        $this->execute('UPDATE university SET name = :n WHERE university_id = :id', ['n' => $name, 'id' => $id]);
    }

    /** Departments plus courses still linked to the university (BR-6). */
    public function dependentCount(int $id): int
    {
        return $this->scalar('SELECT (SELECT COUNT(*) FROM department WHERE university_id = :a)
                                   + (SELECT COUNT(*) FROM course WHERE university_id = :b)', ['a' => $id, 'b' => $id]);
    }

    public function delete(int $id): void
    {
        $this->execute('DELETE FROM university WHERE university_id = :id', ['id' => $id]);
    }

    public function count(): int
    {
        return $this->scalar('SELECT COUNT(*) FROM university');
    }
}
