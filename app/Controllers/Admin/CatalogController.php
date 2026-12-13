<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Session;
use App\Core\ValidationException;

/**
 * Shared list / form / delete flow for the simple reference lists
 * (universities, departments, courses, expertise, interests).
 * This abstract class fixes the steps once (authorize, validate through
 * the service, save, confirm); each subclass fills in its own fields, rows
 * and save / delete calls (inheritance and polymorphism).
 */
abstract class CatalogController extends Controller
{
    /** Route prefix, e.g. "admin/universities". */
    abstract protected function base(): string;

    /** ['singular' => 'university', 'plural' => 'Universities'] */
    abstract protected function names(): array;

    /** Column key => heading for the list table. */
    abstract protected function columns(): array;

    /** Rows for the list; each needs 'id' and 'in_use'. */
    abstract protected function rows(): array;

    /** Form field definitions. */
    abstract protected function fields(): array;

    /** Current values of a record for the edit form. */
    abstract protected function values(int $id): array;

    /** Validate and save; returns the id. Throws ValidationException. */
    abstract protected function persist(?int $id, array $data): int;

    /** Delete; returns a display name. Throws ValidationException when in use. */
    abstract protected function remove(int $id): string;

    /** Display name of one record, for the confirmation page. */
    abstract protected function displayName(int $id): string;

    protected function extraQuery(): array
    {
        return [];
    }

    public function index(): void
    {
        $this->requireAdmin();
        $this->render('admin/catalog/index', $this->common() + [
            'title'   => $this->names()['plural'],
            'columns' => $this->columns(),
            'rows'    => $this->rows(),
        ]);
    }

    public function create(): void
    {
        $this->requireAdmin();
        $this->form(null, [], []);
    }

    public function store(): void
    {
        $this->requireAdmin();
        $data = $this->collect();
        try {
            $id = $this->persist(null, $data);
            Session::flash('success', ucfirst($this->names()['singular']) . ' "' . $this->labelOf($data) . '" was added.');
            $this->redirect($this->base(), $this->extraQuery() + ['highlight' => $id]);
        } catch (ValidationException $e) {
            http_response_code(422);
            $this->form(null, $data, $e->errors);
        }
    }

    public function edit(): void
    {
        $this->requireAdmin();
        $id = $this->intParam('id');
        $this->form($id, $this->values($id), []);
    }

    public function update(): void
    {
        $this->requireAdmin();
        $id = $this->intParam('id');
        $data = $this->collect();
        try {
            $this->persist($id, $data);
            Session::flash('success', 'Changes to "' . $this->labelOf($data) . '" were saved.');
            $this->redirect($this->base(), $this->extraQuery() + ['highlight' => $id]);
        } catch (ValidationException $e) {
            http_response_code(422);
            $this->form($id, $data, $e->errors);
        }
    }

    public function confirmDelete(): void
    {
        $this->requireAdmin();
        $id = $this->intParam('id');
        $this->render('admin/confirm_delete', [
            'title'   => 'Delete ' . $this->names()['singular'],
            'what'    => $this->displayName($id),
            'details' => 'This cannot be undone. Records that are still in use cannot be deleted.',
            'action'  => url($this->base() . '/delete', $this->extraQuery() + ['id' => $id]),
            'cancel'  => url($this->base(), $this->extraQuery()),
        ]);
    }

    public function destroy(): void
    {
        $this->requireAdmin();
        try {
            $name = $this->remove($this->intParam('id'));
            Session::flash('success', ucfirst($this->names()['singular']) . " \"$name\" was deleted.");
        } catch (ValidationException $e) {
            Session::flash('danger', 'Not deleted. ' . implode(' ', $e->errors));
        }
        $this->redirect($this->base(), $this->extraQuery());
    }

    private function common(): array
    {
        return ['base' => $this->base(), 'names' => $this->names(), 'extraQuery' => $this->extraQuery()];
    }

    private function collect(): array
    {
        $data = [];
        foreach ($this->fields() as $field) {
            $data[$field['name']] = $field['type'] === 'select' ? (int) $this->input($field['name'], 0) : (string) $this->input($field['name'], '');
        }
        return $data;
    }

    private function labelOf(array $data): string
    {
        return (string) ($data['name'] ?? '');
    }

    private function form(?int $id, array $values, array $errors): void
    {
        $this->render('admin/catalog/form', $this->common() + [
            'title'  => ($id ? 'Edit ' : 'Add ') . $this->names()['singular'],
            'id'     => $id,
            'fields' => $this->fields(),
            'values' => $values,
            'errors' => $errors,
        ]);
    }
}
