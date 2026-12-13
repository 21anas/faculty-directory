<?php
/**
 * Loads configuration, registers the PSR-4 style autoloader for the App\ namespace
 * and defines small global helpers used by the views.
 */
declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));

spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
        return;
    }
    $file = BASE_PATH . '/app/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

/** Escape a value for safe HTML output (prevents XSS). */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Build an application URL relative to the front controller. */
function url(string $path = '', array $query = []): string
{
    return \App\Core\Router::baseUrl() . '/' . ltrim($path, '/') . ($query ? '?' . http_build_query($query) : '');
}

/** Build a URL to a static asset inside public/assets. */
function asset(string $path): string
{
    return \App\Core\Router::assetBase() . '/assets/' . ltrim($path, '/');
}

/** Current path relative to the application, e.g. "/admin/faculty". */
function current_path(): string
{
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $base = \App\Core\Router::baseUrl();
    if ($base !== '' && str_starts_with($path, $base)) {
        $path = substr($path, strlen($base));
    } elseif (str_ends_with($base, '/public') && strlen($base) > 7 && str_starts_with($path, substr($base, 0, -7))) {
        $path = substr($path, strlen($base) - 7);
    }
    if (str_starts_with($path, '/index.php')) {
        $path = substr($path, strlen('/index.php'));
    }
    return '/' . trim($path, '/');
}

/** Initials of the significant words, e.g. "Delta Institute of Technology" => "DIT". */
function initials(string $text): string
{
    $words = preg_split('/[\s\-]+/', $text) ?: [];
    $skip = ['of', 'and', 'the', 'for', 'in'];
    $out = '';
    foreach ($words as $w) {
        if ($w !== '' && !in_array(strtolower($w), $skip, true)) {
            $out .= mb_strtoupper(mb_substr($w, 0, 1));
        }
    }
    return $out;
}

/** The catalogue "call number" shown on cards and profiles, e.g. "NVU · CS · 0007". */
function call_number(\App\Models\Faculty $f): string
{
    return initials($f->universityName) . ' · ' . initials($f->departmentName) . ' · ' . str_pad((string) $f->facultyId, 4, '0', STR_PAD_LEFT);
}

/** CSRF hidden input for every form that changes data. */
function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(\App\Core\Session::csrfToken()) . '">';
}
