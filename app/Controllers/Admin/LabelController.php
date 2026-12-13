<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\HttpException;
use App\Services\LabelService;

/** Module 7: areas of expertise and professional interests (?kind=expertise|interest). */
final class LabelController extends CatalogController
{
    private string $kind;

    public function __construct()
    {
        $kind = (string) ($_GET['kind'] ?? 'expertise');
        if (!isset(LabelService::NAMES[$kind])) {
            throw new HttpException(404, 'This list does not exist.');
        }
        $this->kind = $kind;
    }

    protected function base(): string { return 'admin/labels'; }

    protected function extraQuery(): array { return ['kind' => $this->kind]; }

    protected function names(): array
    {
        return LabelService::NAMES[$this->kind];
    }

    protected function columns(): array
    {
        return ['name' => 'Name', 'faculty' => 'Faculty linked'];
    }

    protected function rows(): array
    {
        return array_map(fn ($r) => $r + ['in_use' => $r['faculty'] > 0], (new LabelService($this->kind))->list());
    }

    protected function fields(): array
    {
        return [['name' => 'name', 'label' => 'Name', 'type' => 'text', 'max' => 100, 'required' => true]];
    }

    protected function values(int $id): array
    {
        return ['name' => (new LabelService($this->kind))->get($id)->name];
    }

    protected function persist(?int $id, array $data): int
    {
        return (new LabelService($this->kind))->save($id, $data['name']);
    }

    protected function remove(int $id): string
    {
        return (new LabelService($this->kind))->delete($id);
    }

    protected function displayName(int $id): string
    {
        return (new LabelService($this->kind))->get($id)->name;
    }
}
