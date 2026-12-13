<?php
declare(strict_types=1);

namespace App\Models;

/**
 * Design pattern: IMMUTABLE. Every property is readonly and set only in the
 * constructor; no method changes the object after it is created.
 * An administrator account. The password is stored only as a hash (NFR-7). */
final class Admin
{
    public function __construct(
        public readonly int $adminId,
        public readonly string $username,
        public readonly string $passwordHash,
        public readonly string $fullName,
    ) {
    }

    public static function fromRow(array $row): self
    {
        return new self((int) $row['admin_id'], $row['username'], $row['password_hash'], $row['full_name']);
    }

    public function verifyPassword(string $password): bool
    {
        return password_verify($password, $this->passwordHash);
    }
}
