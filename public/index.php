<?php
/**
 * Single entry point: every request enters the application here.
 */
declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\HttpException;
use App\Core\Session;
use App\Core\View;

// When run with "php -S", let the built-in server return static files directly.
if (PHP_SAPI === 'cli-server') {
    $file = __DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if (is_file($file)) {
        return false;
    }
}

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');

Session::start();
$router = require BASE_PATH . '/app/routes.php';

try {
    $router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', $_SERVER['REQUEST_URI'] ?? '/');
} catch (HttpException $e) {
    http_response_code($e->status);
    (new View())->render('errors/error', [
        'title'   => $e->status === 404 ? 'Not found' : 'Access denied',
        'status'  => $e->status,
        'message' => $e->getMessage(),
    ]);
} catch (Throwable $e) {
    error_log((string) $e);
    http_response_code(500);
    (new View())->render('errors/error', [
        'title'   => 'Something went wrong',
        'status'  => 500,
        'message' => 'The server could not finish this request. Nothing was changed. Please try again in a moment.',
    ]);
}
