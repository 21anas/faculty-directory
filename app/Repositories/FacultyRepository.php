<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Models\Course;
use App\Models\ExpertiseArea;
use App\Models\Faculty;
use App\Models\ProfessionalInterest;
use App\Search\SearchCriteria;
use App\Search\SearchFilter;
use App\Search\SearchResult;
use Throwable;

final class FacultyRepository extends Repository
{
    private const SELECT = 'SELECT f.*, d.name AS department_name, d.university_id, u.name AS university_name
        FROM faculty f
        JOIN department d ON d.department_id = f.department_id
        JOIN university u ON u.university_id = d.university_id';

    /**
     * Search published profiles. Active filters are combined with AND;
     * results are sorted by name and paged (TBD-2, TBD-3).
     *
     * @param list<SearchFilter> $filters
     */
    public function search(SearchCriteria $criteria, array $filters, int $pageSize, bool $publishedOnly = true): SearchResult
    {
        $where = $publishedOnly ? ['f.published = 1'] : [];
        $params = [];
        foreach ($filters as $filter) {
            if ($filter->appliesTo($criteria)) {
                [$sql, $p] = $filter->condition($criteria);
                $where[] = $sql;
                $params += $p;
            }
        }
        $whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

        $total = $this->scalar('SELECT COUNT(*) FROM faculty f JOIN department d ON d.department_id = f.department_id' . $whereSql, $params);
        $pages = max(1, (int) ceil($total / $pageSize));
        $page = min($criteria->page, $pages);
        $offset = ($page - 1) * $pageSize;

        $stmt = $this->db->prepare(self::SELECT . $whereSql . ' ORDER BY f.name LIMIT :limit OFFSET :offset');
        foreach ($params as $key => $value) {
            $stmt->bindValue(':' . $key, $value);
        }
        $stmt->bindValue(':limit', $pageSize, \PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, \PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll();

        $items = array_map(fn ($row) => Faculty::fromRow($row, [], $this->expertiseFor((int) $row['faculty_id'])), $rows);
        return new SearchResult($items, $total, $page, $pageSize);
    }

    /** Full profile with courses, expertise and interests, or null when not found. */
    public function findById(int $id, bool $publishedOnly = false): ?Faculty
    {
        $row = $this->fetchOne(self::SELECT . ' WHERE f.faculty_id = :id' . ($publishedOnly ? ' AND f.published = 1' : ''), ['id' => $id]);
        if ($row === null) {
            return null;
        }
        return Faculty::fromRow($row, $this->coursesFor($id), $this->expertiseFor($id), $this->interestsFor($id));
    }

    /** All records for the administrator list (published and unpublished). */
    public function findAllForAdmin(string $name = ''): array
    {
        $sql = self::SELECT . ($name !== '' ? ' WHERE f.name LIKE :n' : '') . ' ORDER BY f.name';
        $rows = $this->fetchAll($sql, $name !== '' ? ['n' => '%' . addcslashes($name, '%_\\') . '%'] : []);
        return array_map(fn ($row) => Faculty::fromRow($row), $rows);
    }

    /**
     * Insert or update a faculty record and replace its links in ONE transaction (FR-26).
     * Either everything is saved or nothing is.
     *
     * @param list<int> $courseIds
     * @param list<int> $expertiseIds
     * @param list<int> $interestIds
     */
    public function save(Faculty $faculty, array $courseIds, array $expertiseIds, array $interestIds): int
    {
        $this->db->beginTransaction();
        try {
            $data = [
                'department_id' => $faculty->departmentId,
                'name'          => $faculty->name,
                'title'         => $faculty->title,
                'email'         => $faculty->email,
                'biography'     => $faculty->biography,
                'published'     => $faculty->published ? 1 : 0,
            ];
            if ($faculty->facultyId === null) {
                $this->execute('INSERT INTO faculty (department_id, name, title, email, biography, published)
                    VALUES (:department_id, :name, :title, :email, :biography, :published)', $data);
                $id = (int) $this->db->lastInsertId();
            } else {
                $id = $faculty->facultyId;
                $this->execute('UPDATE faculty SET department_id = :department_id, name = :name, title = :title,
                    email = :email, biography = :biography, published = :published WHERE faculty_id = :id', $data + ['id' => $id]);
            }

            $this->replaceLinks('faculty_course', 'course_id', $id, $courseIds);
            $this->replaceLinks('faculty_expertise', 'expertise_id', $id, $expertiseIds);
            $this->replaceLinks('faculty_interest', 'interest_id', $id, $interestIds);

            $this->db->commit();
            return $id;
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /** Delete the record; ON DELETE CASCADE removes its junction rows (FR-28, BR-7). */
    public function delete(int $id): bool
    {
        return $this->execute('DELETE FROM faculty WHERE faculty_id = :id', ['id' => $id]) > 0;
    }

    public function exists(int $id): bool
    {
        return $this->scalar('SELECT COUNT(*) FROM faculty WHERE faculty_id = :id', ['id' => $id]) > 0;
    }

    public function count(bool $publishedOnly = false): int
    {
        return $this->scalar('SELECT COUNT(*) FROM faculty' . ($publishedOnly ? ' WHERE published = 1' : ''));
    }

    public function linkCount(int $id): int
    {
        return $this->scalar('SELECT (SELECT COUNT(*) FROM faculty_course WHERE faculty_id = :a)
            + (SELECT COUNT(*) FROM faculty_expertise WHERE faculty_id = :b)
            + (SELECT COUNT(*) FROM faculty_interest WHERE faculty_id = :c)', ['a' => $id, 'b' => $id, 'c' => $id]);
    }

    /** Recently updated records for the dashboard. */
    public function recent(int $limit = 5): array
    {
        $stmt = $this->db->prepare(self::SELECT . ' ORDER BY f.updated_at DESC, f.faculty_id DESC LIMIT :l');
        $stmt->bindValue(':l', $limit, \PDO::PARAM_INT);
        $stmt->execute();
        return array_map(fn ($row) => Faculty::fromRow($row), $stmt->fetchAll());
    }

    /** @param list<int> $ids */
    private function replaceLinks(string $table, string $column, int $facultyId, array $ids): void
    {
        // $table and $column come from the fixed calls above, never from user input.
        $this->execute("DELETE FROM $table WHERE faculty_id = :f", ['f' => $facultyId]);
        $stmt = $this->db->prepare("INSERT INTO $table (faculty_id, $column) VALUES (:f, :v)");
        foreach (array_unique($ids) as $value) {
            $stmt->execute(['f' => $facultyId, 'v' => $value]);
        }
    }

    /** @return list<Course> */
    private function coursesFor(int $id): array
    {
        return array_map([Course::class, 'fromRow'], $this->fetchAll(
            'SELECT c.* FROM course c JOIN faculty_course fc ON fc.course_id = c.course_id
             WHERE fc.faculty_id = :id ORDER BY c.course_code', ['id' => $id]));
    }

    /** @return list<ExpertiseArea> */
    private function expertiseFor(int $id): array
    {
        return array_map(fn ($r) => new ExpertiseArea((int) $r['expertise_id'], $r['name']), $this->fetchAll(
            'SELECT e.* FROM expertise_area e JOIN faculty_expertise fe ON fe.expertise_id = e.expertise_id
             WHERE fe.faculty_id = :id ORDER BY e.name', ['id' => $id]));
    }

    /** @return list<ProfessionalInterest> */
    private function interestsFor(int $id): array
    {
        return array_map(fn ($r) => new ProfessionalInterest((int) $r['interest_id'], $r['name']), $this->fetchAll(
            'SELECT p.* FROM professional_interest p JOIN faculty_interest fi ON fi.interest_id = p.interest_id
             WHERE fi.faculty_id = :id ORDER BY p.name', ['id' => $id]));
    }
}
