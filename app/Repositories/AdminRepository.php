<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Models\Admin;

final class AdminRepository extends Repository
{
    public function findByUsername(string $username): ?Admin
    {
        $row = $this->fetchOne('SELECT * FROM admin WHERE username = :u', ['u' => $username]);
        return $row ? Admin::fromRow($row) : null;
    }

    public function findById(int $id): ?Admin
    {
        $row = $this->fetchOne('SELECT * FROM admin WHERE admin_id = :id', ['id' => $id]);
        return $row ? Admin::fromRow($row) : null;
    }
}
