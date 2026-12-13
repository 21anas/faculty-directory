<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\ValidationException;
use App\Models\Faculty;
use App\Repositories\CourseRepository;
use App\Repositories\DepartmentRepository;
use App\Repositories\FacultyRepository;
use App\Repositories\LabelRepository;
use App\Repositories\UniversityRepository;
use App\Search\CourseFilter;
use App\Search\DepartmentFilter;
use App\Search\ExpertiseFilter;
use App\Search\InterestFilter;
use App\Search\NameFilter;
use App\Search\SearchCriteria;
use App\Search\SearchResult;
use App\Search\UniversityFilter;

/**
 * Public side of the directory: browse, search / filter and view profiles.
 * Design pattern: DELEGATION. search() and getProfile() delegate to
 * FacultyRepository through an association.
 */
final class DirectoryService
{
    public const MAX_NAME_LENGTH = 100;

    private FacultyRepository $faculty;

    public function __construct(?FacultyRepository $faculty = null, private int $pageSize = 10)
    {
        $this->faculty = $faculty ?? new FacultyRepository();
    }

    /** The search filters used by the directory, one class per criterion. */
    public static function filters(): array
    {
        return [new NameFilter(), new UniversityFilter(), new DepartmentFilter(), new CourseFilter(), new ExpertiseFilter(), new InterestFilter()];
    }

    /** Validates the criteria (FR-14) and returns one page of published profiles. */
    public function search(SearchCriteria $criteria): SearchResult
    {
        $errors = $this->validate($criteria);
        if ($errors) {
            throw new ValidationException($errors);
        }
        return $this->faculty->search($criteria, self::filters(), $this->pageSize, true);
    }

    /** @return array<string,string> */
    public function validate(SearchCriteria $criteria): array
    {
        $errors = [];
        if ($criteria->name !== '' && mb_strlen($criteria->name) < 2) {
            $errors['q'] = 'Type at least 2 letters of the name, or leave the box empty to see everyone.';
        }
        if (mb_strlen($criteria->name) > self::MAX_NAME_LENGTH) {
            $errors['q'] = 'The name can be at most ' . self::MAX_NAME_LENGTH . ' characters.';
        }
        if ($criteria->name !== '' && preg_match('/[<>{}\[\];]/', $criteria->name)) {
            $errors['q'] = 'Use letters, spaces, dots and hyphens only in the name.';
        }
        if ($criteria->departmentId !== null) {
            $department = (new DepartmentRepository())->findById($criteria->departmentId);
            if ($department === null) {
                $errors['department'] = 'Choose a department from the list.';
            } elseif ($criteria->universityId !== null && $department->universityId !== $criteria->universityId) {
                $errors['department'] = 'This department is not part of the selected university. Choose another department or "All universities".';
            }
        }
        if ($criteria->universityId !== null && (new UniversityRepository())->findById($criteria->universityId) === null) {
            $errors['university'] = 'Choose a university from the list.';
        }
        if ($criteria->courseId !== null && (new CourseRepository())->findById($criteria->courseId) === null) {
            $errors['course'] = 'Choose a course from the list.';
        }
        return $errors;
    }

    /** Published profile or null (unknown and unpublished look the same: FR-18, NFR-8). */
    public function getProfile(int $id): ?Faculty
    {
        return $this->faculty->findById($id, true);
    }

    /** Lists for the filter drop-downs. */
    public function filterOptions(): array
    {
        return [
            'universities' => (new UniversityRepository())->findAll(),
            'departments'  => (new DepartmentRepository())->findAll(),
            'courses'      => (new CourseRepository())->findAll(),
            'expertise'    => (new LabelRepository(LabelRepository::EXPERTISE))->findAll(),
            'interests'    => (new LabelRepository(LabelRepository::INTEREST))->findAll(),
        ];
    }
}
