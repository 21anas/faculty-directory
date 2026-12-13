<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\HttpException;
use App\Core\ValidationException;
use App\Core\Validator;
use App\Repositories\CourseRepository;
use App\Repositories\DepartmentRepository;
use App\Repositories\UniversityRepository;

/**
 * Administrator maintenance of the university structure:
 * universities, departments and courses (FR-10, FR-29, FR-31).
 */
final class CatalogService
{
    public function __construct(
        private ?UniversityRepository $universities = null,
        private ?DepartmentRepository $departments = null,
        private ?CourseRepository $courses = null,
    ) {
        $this->universities ??= new UniversityRepository();
        $this->departments ??= new DepartmentRepository();
        $this->courses ??= new CourseRepository();
    }

    // ---- Universities -------------------------------------------------

    public function saveUniversity(?int $id, string $name): int
    {
        $name = trim($name);
        $v = (new Validator())->required('name', $name, 'University name')->maxLength('name', $name, 150, 'University name');
        if (!$v->fails() && $this->universities->nameExists($name, $id)) {
            $v->add('name', 'A university with this name already exists.');
        }
        if ($v->fails()) {
            throw new ValidationException($v->errors());
        }
        if ($id === null) {
            return $this->universities->create($name);
        }
        $this->requireUniversity($id);
        $this->universities->update($id, $name);
        return $id;
    }

    /** Refuses to delete a university that still has departments or courses (BR-6). */
    public function deleteUniversity(int $id): string
    {
        $university = $this->requireUniversity($id);
        if ($this->universities->dependentCount($id) > 0) {
            throw new ValidationException(['delete' => $university->name . ' still has departments or courses. Delete or move them first.']);
        }
        $this->universities->delete($id);
        return $university->name;
    }

    public function requireUniversity(int $id): \App\Models\University
    {
        return $this->universities->findById($id) ?? throw new HttpException(404, 'This university no longer exists.');
    }

    // ---- Departments --------------------------------------------------

    public function saveDepartment(?int $id, int $universityId, string $name): int
    {
        $name = trim($name);
        $v = (new Validator())
            ->required('university_id', $universityId, 'University')
            ->required('name', $name, 'Department name')
            ->maxLength('name', $name, 150, 'Department name');
        if ($universityId > 0 && $this->universities->findById($universityId) === null) {
            $v->add('university_id', 'Choose a university from the list.');
        }
        if (!$v->fails() && $this->departments->nameExists($universityId, $name, $id)) {
            $v->add('name', 'This university already has a department with this name.');
        }
        if ($id !== null && !$v->fails()) {
            $current = $this->requireDepartment($id);
            if ($current->universityId !== $universityId && $this->departments->facultyCount($id) > 0) {
                $v->add('university_id', 'This department has faculty members, so it cannot move to another university.');
            }
        }
        if ($v->fails()) {
            throw new ValidationException($v->errors());
        }
        if ($id === null) {
            return $this->departments->create($universityId, $name);
        }
        $this->departments->update($id, $universityId, $name);
        return $id;
    }

    /** Refuses to delete a department that still has faculty members (BR-6). */
    public function deleteDepartment(int $id): string
    {
        $department = $this->requireDepartment($id);
        $count = $this->departments->facultyCount($id);
        if ($count > 0) {
            throw new ValidationException(['delete' => "$department->name ($department->universityName) still has $count faculty member(s). Move or delete them first."]);
        }
        $this->departments->delete($id);
        return $department->name;
    }

    public function requireDepartment(int $id): \App\Models\Department
    {
        return $this->departments->findById($id) ?? throw new HttpException(404, 'This department no longer exists.');
    }

    // ---- Courses ------------------------------------------------------

    public function saveCourse(?int $id, int $universityId, string $code, string $name): int
    {
        $code = strtoupper(trim($code));
        $name = trim($name);
        $v = (new Validator())
            ->required('university_id', $universityId, 'University')
            ->required('course_code', $code, 'Course code')
            ->maxLength('course_code', $code, 20, 'Course code')
            ->required('name', $name, 'Course name')
            ->maxLength('name', $name, 150, 'Course name');
        if ($code !== '' && !preg_match('/^[A-Z0-9\- ]+$/', $code)) {
            $v->add('course_code', 'Use letters, digits and hyphens only, for example CS101.');
        }
        if ($universityId > 0 && $this->universities->findById($universityId) === null) {
            $v->add('university_id', 'Choose a university from the list.');
        }
        if (!$v->fails() && $this->courses->codeExists($universityId, $code, $id)) {
            $v->add('course_code', 'This university already has a course with this code.');
        }
        if ($id !== null && !$v->fails()) {
            $current = $this->requireCourse($id);
            if ($current->universityId !== $universityId && $this->courses->facultyCount($id) > 0) {
                $v->add('university_id', 'Faculty members teach this course, so it cannot move to another university.');
            }
        }
        if ($v->fails()) {
            throw new ValidationException($v->errors());
        }
        if ($id === null) {
            return $this->courses->create($universityId, $code, $name);
        }
        $this->courses->update($id, $universityId, $code, $name);
        return $id;
    }

    public function deleteCourse(int $id): string
    {
        $course = $this->requireCourse($id);
        $count = $this->courses->facultyCount($id);
        if ($count > 0) {
            throw new ValidationException(['delete' => $course->label() . " is taught by $count faculty member(s). Remove it from their records first."]);
        }
        $this->courses->delete($id);
        return $course->label();
    }

    public function requireCourse(int $id): \App\Models\Course
    {
        return $this->courses->findById($id) ?? throw new HttpException(404, 'This course no longer exists.');
    }
}
