<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Session;
use App\Core\ValidationException;
use App\Repositories\CourseRepository;
use App\Repositories\DepartmentRepository;
use App\Repositories\FacultyRepository;
use App\Repositories\LabelRepository;
use App\Services\FacultyService;

/** Module 4: faculty management, add / view / update / delete (UC-5 to UC-8). */
final class FacultyController extends Controller
{
    public function index(): void
    {
        $this->requireAdmin();
        $q = (string) $this->input('q', '');
        $this->render('admin/faculty/index', [
            'title'   => 'Faculty records',
            'q'       => $q,
            'records' => (new FacultyService())->list(mb_substr($q, 0, 100)),
        ]);
    }

    public function create(): void
    {
        $this->requireAdmin();
        $this->form('Add faculty member', null, ['published' => true], []);
    }

    public function store(): void
    {
        $this->requireAdmin();
        $data = $this->formData();
        try {
            $id = (new FacultyService())->create($data);
            Session::flash('success', "Faculty member \"{$data['name']}\" was added.");
            $this->redirect('admin/faculty', ['highlight' => $id]);
        } catch (ValidationException $e) {
            http_response_code(422);
            $this->form('Add faculty member', null, $data, $e->errors);
        }
    }

    public function edit(): void
    {
        $this->requireAdmin();
        $f = (new FacultyService())->get($this->intParam('id'));
        $data = [
            'name' => $f->name, 'title' => $f->title, 'email' => $f->email, 'biography' => $f->biography,
            'department_id' => $f->departmentId, 'published' => $f->published,
            'courses'   => array_map(fn ($c) => $c->courseId, $f->courses),
            'expertise' => array_map(fn ($l) => $l->id, $f->expertise),
            'interests' => array_map(fn ($l) => $l->id, $f->interests),
        ];
        $this->form('Edit ' . $f->name, $f->facultyId, $data, []);
    }

    public function update(): void
    {
        $this->requireAdmin();
        $id = $this->intParam('id');
        $data = $this->formData();
        try {
            (new FacultyService())->update($id, $data);
            Session::flash('success', "Changes to \"{$data['name']}\" were saved.");
            $this->redirect('admin/faculty', ['highlight' => $id]);
        } catch (ValidationException $e) {
            http_response_code(422);
            $this->form('Edit ' . $data['name'], $id, $data, $e->errors);
        }
    }

    /** Confirmation step before delete (BR-8). */
    public function confirmDelete(): void
    {
        $this->requireAdmin();
        $f = (new FacultyService())->get($this->intParam('id'));
        $this->render('admin/confirm_delete', [
            'title'   => 'Delete faculty member',
            'what'    => $f->name,
            'details' => sprintf('%s, %s. Their %d course, expertise and interest link(s) will also be removed.',
                $f->departmentName, $f->universityName, (new FacultyRepository())->linkCount($f->facultyId)),
            'action'  => url('admin/faculty/delete', ['id' => $f->facultyId]),
            'cancel'  => url('admin/faculty'),
        ]);
    }

    public function destroy(): void
    {
        $this->requireAdmin();
        $name = (new FacultyService())->delete($this->intParam('id'));
        Session::flash('success', "Faculty member \"$name\" and their links were deleted.");
        $this->redirect('admin/faculty');
    }

    private function formData(): array
    {
        return [
            'name'          => (string) $this->input('name', ''),
            'title'         => (string) $this->input('title', ''),
            'email'         => (string) $this->input('email', ''),
            'biography'     => (string) $this->input('biography', ''),
            'department_id' => (int) $this->input('department_id', 0),
            'published'     => isset($_POST['published']),
            'courses'       => $this->intList('courses'),
            'expertise'     => $this->intList('expertise'),
            'interests'     => $this->intList('interests'),
        ];
    }

    private function form(string $title, ?int $id, array $data, array $errors): void
    {
        $this->render('admin/faculty/form', [
            'title'       => $title,
            'id'          => $id,
            'data'        => $data,
            'errors'      => $errors,
            'departments' => (new DepartmentRepository())->findAll(),
            'courses'     => (new CourseRepository())->findAll(),
            'expertise'   => (new LabelRepository(LabelRepository::EXPERTISE))->findAll(),
            'interests'   => (new LabelRepository(LabelRepository::INTEREST))->findAll(),
        ]);
    }
}
