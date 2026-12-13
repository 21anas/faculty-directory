<?php
declare(strict_types=1);

use App\Controllers\Admin\CourseController;
use App\Controllers\Admin\DashboardController;
use App\Controllers\Admin\DepartmentController;
use App\Controllers\Admin\FacultyController;
use App\Controllers\Admin\LabelController;
use App\Controllers\Admin\UniversityController;
use App\Controllers\AuthController;
use App\Controllers\DirectoryController;
use App\Controllers\ProfileController;
use App\Core\Router;

$router = new Router();

// Public pages
$router->get('/', DirectoryController::class, 'index');
$router->get('/faculty', ProfileController::class, 'show');

// Authentication
$router->get('/admin/login', AuthController::class, 'loginForm');
$router->post('/admin/login', AuthController::class, 'login');
$router->post('/admin/logout', AuthController::class, 'logout');

// Administrator pages (every action checks the session on the server)
$router->get('/admin', DashboardController::class, 'index');

$router->get('/admin/faculty', FacultyController::class, 'index');
$router->get('/admin/faculty/create', FacultyController::class, 'create');
$router->post('/admin/faculty/create', FacultyController::class, 'store');
$router->get('/admin/faculty/edit', FacultyController::class, 'edit');
$router->post('/admin/faculty/edit', FacultyController::class, 'update');
$router->get('/admin/faculty/delete', FacultyController::class, 'confirmDelete');
$router->post('/admin/faculty/delete', FacultyController::class, 'destroy');

foreach ([
    'universities' => UniversityController::class,
    'departments'  => DepartmentController::class,
    'courses'      => CourseController::class,
    'labels'       => LabelController::class,
] as $segment => $controller) {
    $router->get("/admin/$segment", $controller, 'index');
    $router->get("/admin/$segment/create", $controller, 'create');
    $router->post("/admin/$segment/create", $controller, 'store');
    $router->get("/admin/$segment/edit", $controller, 'edit');
    $router->post("/admin/$segment/edit", $controller, 'update');
    $router->get("/admin/$segment/delete", $controller, 'confirmDelete');
    $router->post("/admin/$segment/delete", $controller, 'destroy');
}

return $router;
