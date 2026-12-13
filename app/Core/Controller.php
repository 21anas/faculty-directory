<?php
declare(strict_types=1);

namespace App\Core;

use App\Services\AuthService;

/** Base class for every controller (the C in MVC). */
abstract class Controller
{
    protected function render(string $template, array $data = []): void
    {
        (new View())->render($template, $data);
    }

    protected function redirect(string $path, array $query = []): never
    {
        header('Location: ' . url($path, $query));
        exit;
    }

    protected function input(string $key, mixed $default = null): mixed
    {
        $value = $_POST[$key] ?? $_GET[$key] ?? $default;
        return is_string($value) ? trim($value) : $value;
    }

    /** Integer list from a multi-select field such as courses[]. */
    protected function intList(string $key): array
    {
        $values = $_POST[$key] ?? [];
        if (!is_array($values)) {
            return [];
        }
        return array_values(array_unique(array_filter(array_map('intval', $values), fn ($v) => $v > 0)));
    }

    protected function intParam(string $key): int
    {
        $value = $_GET[$key] ?? $_POST[$key] ?? null;
        if ($value === null || !ctype_digit((string) $value)) {
            throw new HttpException(404, 'The requested record was not found.');
        }
        return (int) $value;
    }

    /**
     * Server-side authorization of every administrator action (FR-23, NFR-3).
     * POST requests must also carry a valid CSRF token.
     */
    protected function requireAdmin(): array
    {
        $admin = (new AuthService())->currentAdmin();
        if ($admin === null) {
            Session::flash('warning', 'Please sign in as an administrator to continue.');
            $this->redirect('admin/login');
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && !Session::checkCsrf($_POST['_csrf'] ?? null)) {
            throw new HttpException(403, 'Your session form expired. Please go back, reload the page and try again.');
        }
        return $admin;
    }
}
