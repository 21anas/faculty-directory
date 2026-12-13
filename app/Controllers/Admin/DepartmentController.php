<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Repositories\DepartmentRepository;
use App\Repositories\UniversityRepository;
use App\Services\CatalogService;

/** Module 5: department management (each department belongs to one university). */
final class DepartmentController extends CatalogController
{
    protected function base(): string { return 'admin/departments'; }

    protected function names(): array { return ['singular' => 'department', 'plural' => 'Departments']; }

    protected function columns(): array
    {
        return ['name' => 'Department', 'university_name' => 'University', 'faculty' => 'Faculty'];
    }

    protected function rows(): array
    {
        return array_map(fn ($r) => $r + ['id' => $r['department_id'], 'in_use' => $r['faculty'] > 0],
            (new DepartmentRepository())->findAllWithCounts());
    }

    protected function fields(): array
    {
        $options = [];
        foreach ((new UniversityRepository())->findAll() as $u) {
            $options[$u->universityId] = $u->name;
        }
        return [
            ['name' => 'university_id', 'label' => 'University', 'type' => 'select', 'options' => $options, 'required' => true],
            ['name' => 'name', 'label' => 'Department name', 'type' => 'text', 'max' => 150, 'required' => true],
        ];
    }

    protected function values(int $id): array
    {
        $d = (new CatalogService())->requireDepartment($id);
        return ['university_id' => $d->universityId, 'name' => $d->name];
    }

    protected function persist(?int $id, array $data): int
    {
        return (new CatalogService())->saveDepartment($id, $data['university_id'], $data['name']);
    }

    protected function remove(int $id): string
    {
        return (new CatalogService())->deleteDepartment($id);
    }

    protected function displayName(int $id): string
    {
        $d = (new CatalogService())->requireDepartment($id);
        return "$d->name ($d->universityName)";
    }
}
