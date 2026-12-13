<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Session;
use App\Repositories\AdminRepository;

/** Administrator sign-in, sign-out and session check (FR-19 to FR-23). */
final class AuthService
{
    public const GENERIC_ERROR = 'The username or password is incorrect.';

    public function __construct(private ?AdminRepository $admins = null)
    {
    }

    /** Returns true and opens a protected session when the credentials are valid. */
    public function login(string $username, string $password): bool
    {
        $admin = $username === '' || $password === '' ? null : $this->admins()->findByUsername($username);
        // Same generic answer for unknown user and wrong password (FR-21, NFR-6).
        if ($admin === null || !$admin->verifyPassword($password)) {
            return false;
        }
        Session::regenerate(); // new session id after sign-in prevents session fixation
        Session::set('admin', ['id' => $admin->adminId, 'username' => $admin->username, 'name' => $admin->fullName]);
        return true;
    }

    public function logout(): void
    {
        Session::destroy();
    }

    /** @return array{id:int,username:string,name:string}|null */
    public function currentAdmin(): ?array
    {
        $admin = Session::get('admin');
        return is_array($admin) ? $admin : null;
    }

    public function verifyAdmin(): bool
    {
        return $this->currentAdmin() !== null;
    }

    private function admins(): AdminRepository
    {
        return $this->admins ??= new AdminRepository();
    }
}
