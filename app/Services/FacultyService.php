<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\HttpException;
use App\Core\ValidationException;
use App\Core\Validator;
use App\Models\Faculty;
use App\Repositories\CourseRepository;
use App\Repositories\DepartmentRepository;
use App\Repositories\FacultyRepository;
use App\Repositories\LabelRepository;

/**
 * Design pattern: DELEGATION. The service keeps an association to
 * FacultyRepository and delegates the data work to it (for example list()
 * calls findAllForAdmin()) instead of inheriting from it.
 *
 * Administrator use cases on faculty records: add, view, update, delete.
 * Order for every write: (authorize in the controller) then validate, then save, then confirm.
 */
final class FacultyService
{
    public function __construct(
        private ?FacultyRepository $faculty = null,
        private ?DepartmentRepository $departments = null,
        private ?CourseRepository $courses = null,
    ) {
        $this->faculty ??= new FacultyRepository();
        $this->departments ??= new DepartmentRepository();
        $this->courses ??= new CourseRepository();
    }

    public function list(string $name = ''): array
    {
        return $this->faculty->findAllForAdmin($name);
    }

    public function get(int $id): Faculty
    {
        return $this->faculty->findById($id) ?? throw new HttpException(404, 'This faculty record no longer exists.');
    }

    /** @return int new faculty id */
    public function create(array $data): int
    {
        [$faculty, $links] = $this->validated(null, $data);
        return $this->faculty->save($faculty, ...$links);
    }

    public function update(int $id, array $data): void
    {
        if (!$this->faculty->exists($id)) {
            throw new HttpException(404, 'This faculty record no longer exists.');
        }
        [$faculty, $links] = $this->validated($id, $data);
        $this->faculty->save($faculty, ...$links);
    }

    /** @return string name of the deleted member, for the success message */
    public function delete(int $id): string
    {
        $record = $this->faculty->findById($id) ?? throw new HttpException(404, 'This faculty record no longer exists.');
        $this->faculty->delete($id);
        return $record->name;
    }

    /**
     * Checks required fields, lengths, email and every relationship (FR-25, FR-30).
     * @return array{0:Faculty,1:array{0:list<int>,1:list<int>,2:list<int>}}
     */
    private function validated(?int $id, array $data): array
    {
        $name = trim((string) ($data['name'] ?? ''));
        $title = trim((string) ($data['title'] ?? ''));
        $email = trim((string) ($data['email'] ?? ''));
        $biography = trim((string) ($data['biography'] ?? ''));
        $departmentId = (int) ($data['department_id'] ?? 0);
        $courseIds = array_map('intval', $data['courses'] ?? []);
        $expertiseIds = array_map('intval', $data['expertise'] ?? []);
        $interestIds = array_map('intval', $data['interests'] ?? []);

        $v = (new Validator())
            ->required('name', $name, 'Full name')
            ->maxLength('name', $name, 150, 'Full name')
            ->maxLength('title', $title, 80, 'Title')
            ->email('email', $email)
            ->maxLength('email', $email, 150, 'Email')
            ->maxLength('biography', $biography, 2000, 'Biography')
            ->required('department_id', $departmentId, 'Department');

        $department = $departmentId > 0 ? $this->departments->findById($departmentId) : null;
        if ($departmentId > 0 && $department === null) {
            $v->add('department_id', 'Choose a department from the list.');
        }
        if ($department !== null) {
            $outside = $this->courses->idsOutsideUniversity($courseIds, $department->universityId);
            if ($outside) {
                $v->add('courses', 'Some selected courses are not offered by ' . $department->universityName
                    . '. A faculty member can only teach courses of their own university.');
            }
        }
        if ((new LabelRepository(LabelRepository::EXPERTISE))->missingIds($expertiseIds)) {
            $v->add('expertise', 'Choose areas of expertise from the list.');
        }
        if ((new LabelRepository(LabelRepository::INTEREST))->missingIds($interestIds)) {
            $v->add('interests', 'Choose professional interests from the list.');
        }
        if ($v->fails()) {
            throw new ValidationException($v->errors());
        }

        $faculty = new Faculty($id, $departmentId, $name, $title ?: null, $email ?: null, $biography ?: null, !empty($data['published']));
        return [$faculty, [$courseIds, $expertiseIds, $interestIds]];
    }
}
