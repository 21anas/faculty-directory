<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Repositories\CourseRepository;
use App\Repositories\DepartmentRepository;
use App\Repositories\FacultyRepository;
use App\Repositories\LabelRepository;
use App\Repositories\UniversityRepository;

/** Module 8: administrator dashboard with record counts and recent changes. */
final class DashboardController extends Controller
{
    public function index(): void
    {
        $admin = $this->requireAdmin();
        $faculty = new FacultyRepository();
        $this->render('admin/dashboard', [
            'title' => 'Dashboard',
            'admin' => $admin,
            'stats' => [
                'faculty'      => $faculty->count(),
                'published'    => $faculty->count(true),
                'universities' => (new UniversityRepository())->count(),
                'departments'  => (new DepartmentRepository())->count(),
                'courses'      => (new CourseRepository())->count(),
                'expertise'    => (new LabelRepository(LabelRepository::EXPERTISE))->count(),
                'interests'    => (new LabelRepository(LabelRepository::INTEREST))->count(),
            ],
            'recent' => $faculty->recent(6),
        ]);
    }
}
