<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Models\Course;

final class CourseRepository extends Repository
{
    private const SELECT = 'SELECT c.*, u.name AS university_name FROM course c JOIN university u ON u.university_id = c.university_id';

    /** @return list<Course> */
    public function findAll(?int $universityId = null): array
    {
        $sql = self::SELECT . ($universityId ? ' WHERE c.university_id = :u' : '') . ' ORDER BY u.name, c.course_code';
        return array_map([Course::class, 'fromRow'], $this->fetchAll($sql, $universityId ? ['u' => $universityId] : []));
    }

    public function findAllWithCounts(): array
    {
        return $this->fetchAll(
            'SELECT c.course_id, c.course_code, c.name, u.name AS university_name,
                (SELECT COUNT(*) FROM faculty_course fc WHERE fc.course_id = c.course_id) AS faculty
             FROM course c JOIN university u ON u.university_id = c.university_id
             ORDER BY u.name, c.course_code'
        );
    }

    public function findById(int $id): ?Course
    {
        $row = $this->fetchOne(self::SELECT . ' WHERE c.course_id = :id', ['id' => $id]);
        return $row ? Course::fromRow($row) : null;
    }

    /**
     * Course ids from the list that do NOT belong to the given university (FR-30).
     * @param list<int> $ids
     * @return list<int>
     */
    public function idsOutsideUniversity(array $ids, int $universityId): array
    {
        if ($ids === []) {
            return [];
        }
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $this->db->prepare("SELECT course_id FROM course WHERE course_id IN ($placeholders) AND university_id = ?");
        $stmt->execute([...$ids, $universityId]);
        $inside = array_map('intval', $stmt->fetchAll(\PDO::FETCH_COLUMN));
        return array_values(array_diff($ids, $inside));
    }

    public function codeExists(int $universityId, string $code, ?int $exceptId = null): bool
    {
        return $this->scalar('SELECT COUNT(*) FROM course WHERE university_id = :u AND course_code = :c AND course_id <> :id',
            ['u' => $universityId, 'c' => $code, 'id' => $exceptId ?? 0]) > 0;
    }

    public function create(int $universityId, string $code, string $name): int
    {
        $this->execute('INSERT INTO course (university_id, course_code, name) VALUES (:u, :c, :n)',
            ['u' => $universityId, 'c' => $code, 'n' => $name]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, int $universityId, string $code, string $name): void
    {
        $this->execute('UPDATE course SET university_id = :u, course_code = :c, name = :n WHERE course_id = :id',
            ['u' => $universityId, 'c' => $code, 'n' => $name, 'id' => $id]);
    }

    public function facultyCount(int $id): int
    {
        return $this->scalar('SELECT COUNT(*) FROM faculty_course WHERE course_id = :id', ['id' => $id]);
    }

    public function delete(int $id): void
    {
        $this->execute('DELETE FROM course WHERE course_id = :id', ['id' => $id]);
    }

    public function count(): int
    {
        return $this->scalar('SELECT COUNT(*) FROM course');
    }
}
