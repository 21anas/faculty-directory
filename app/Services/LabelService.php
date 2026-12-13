<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\HttpException;
use App\Core\ValidationException;
use App\Core\Validator;
use App\Models\Label;
use App\Repositories\LabelRepository;

/** Administrator maintenance of areas of expertise and professional interests. */
final class LabelService
{
    public const NAMES = [
        LabelRepository::EXPERTISE => ['plural' => 'Areas of expertise', 'singular' => 'area of expertise'],
        LabelRepository::INTEREST  => ['plural' => 'Professional interests', 'singular' => 'professional interest'],
    ];

    private LabelRepository $labels;

    public function __construct(private readonly string $kind, ?LabelRepository $labels = null)
    {
        if (!isset(self::NAMES[$kind])) {
            throw new HttpException(404, 'This list does not exist.');
        }
        $this->labels = $labels ?? new LabelRepository($kind);
    }

    public function list(): array
    {
        return $this->labels->findAllWithCounts();
    }

    public function get(int $id): Label
    {
        return $this->labels->findById($id) ?? throw new HttpException(404, 'This label no longer exists.');
    }

    public function save(?int $id, string $name): int
    {
        $name = trim($name);
        $v = (new Validator())->required('name', $name, 'Name')->maxLength('name', $name, 100, 'Name');
        if (!$v->fails() && $this->labels->nameExists($name, $id)) {
            $v->add('name', 'This ' . self::NAMES[$this->kind]['singular'] . ' already exists.');
        }
        if ($v->fails()) {
            throw new ValidationException($v->errors());
        }
        if ($id === null) {
            return $this->labels->create($name);
        }
        $this->get($id);
        $this->labels->update($id, $name);
        return $id;
    }

    public function delete(int $id): string
    {
        $label = $this->get($id);
        $count = $this->labels->usageCount($id);
        if ($count > 0) {
            throw new ValidationException(['delete' => "\"$label->name\" is linked to $count faculty member(s). Remove it from their records first."]);
        }
        $this->labels->delete($id);
        return $label->name;
    }
}
