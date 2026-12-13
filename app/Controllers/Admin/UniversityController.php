<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Repositories\UniversityRepository;
use App\Services\CatalogService;

/** Module 5: university management. */
final class UniversityController extends CatalogController
{
    protected function base(): string { return 'admin/universities'; }

    protected function names(): array { return ['singular' => 'university', 'plural' => 'Universities']; }

    protected function columns(): array
    {
        return ['name' => 'University', 'departments' => 'Departments', 'courses' => 'Courses', 'faculty' => 'Faculty'];
    }

    protected function rows(): array
    {
        return array_map(fn ($r) => $r + ['id' => $r['university_id'], 'in_use' => $r['departments'] + $r['courses'] > 0],
            (new UniversityRepository())->findAllWithCounts());
    }

    protected function fields(): array
    {
        return [['name' => 'name', 'label' => 'University name', 'type' => 'text', 'max' => 150, 'required' => true]];
    }

    protected function values(int $id): array
    {
        return ['name' => (new CatalogService())->requireUniversity($id)->name];
    }

    protected function persist(?int $id, array $data): int
    {
        return (new CatalogService())->saveUniversity($id, $data['name']);
    }

    protected function remove(int $id): string
    {
        return (new CatalogService())->deleteUniversity($id);
    }

    protected function displayName(int $id): string
    {
        return (new CatalogService())->requireUniversity($id)->name;
    }
}
