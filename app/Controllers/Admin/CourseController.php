<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Repositories\CourseRepository;
use App\Repositories\UniversityRepository;
use App\Services\CatalogService;

/** Module 6: course management (each course belongs to one university). */
final class CourseController extends CatalogController
{
    protected function base(): string { return 'admin/courses'; }

    protected function names(): array { return ['singular' => 'course', 'plural' => 'Courses']; }

    protected function columns(): array
    {
        return ['course_code' => 'Code', 'name' => 'Course', 'university_name' => 'University', 'faculty' => 'Taught by'];
    }

    protected function rows(): array
    {
        return array_map(fn ($r) => $r + ['id' => $r['course_id'], 'in_use' => $r['faculty'] > 0],
            (new CourseRepository())->findAllWithCounts());
    }

    protected function fields(): array
    {
        $options = [];
        foreach ((new UniversityRepository())->findAll() as $u) {
            $options[$u->universityId] = $u->name;
        }
        return [
            ['name' => 'university_id', 'label' => 'University', 'type' => 'select', 'options' => $options, 'required' => true],
            ['name' => 'course_code', 'label' => 'Course code', 'type' => 'text', 'max' => 20, 'required' => true, 'hint' => 'For example CS101'],
            ['name' => 'name', 'label' => 'Course name', 'type' => 'text', 'max' => 150, 'required' => true],
        ];
    }

    protected function values(int $id): array
    {
        $c = (new CatalogService())->requireCourse($id);
        return ['university_id' => $c->universityId, 'course_code' => $c->courseCode, 'name' => $c->name];
    }

    protected function persist(?int $id, array $data): int
    {
        return (new CatalogService())->saveCourse($id, $data['university_id'], $data['course_code'], $data['name']);
    }

    protected function remove(int $id): string
    {
        return (new CatalogService())->deleteCourse($id);
    }

    protected function displayName(int $id): string
    {
        return (new CatalogService())->requireCourse($id)->label();
    }
}
