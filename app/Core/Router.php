<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Maps "METHOD /path" to a controller action.
 * Works together with public/index.php, the single entry point
 * (design pattern: FRONT CONTROLLER).
 */
final class Router
{
    /** @var array<string, array<string, array{0:class-string,1:string}>> */
    private array $routes = ['GET' => [], 'POST' => []];

    public function get(string $path, string $controller, string $action): void
    {
        $this->routes['GET'][$this->normalise($path)] = [$controller, $action];
    }

    public function post(string $path, string $controller, string $action): void
    {
        $this->routes['POST'][$this->normalise($path)] = [$controller, $action];
    }

    public function dispatch(string $method, string $uri): void
    {
        $path = $this->normalise($this->stripBase(parse_url($uri, PHP_URL_PATH) ?: '/'));
        $method = strtoupper($method);

        if (!isset($this->routes[$method][$path])) {
            $allowed = array_filter(['GET', 'POST'], fn ($m) => isset($this->routes[$m][$path]));
            if ($allowed) {
                http_response_code(405);
                (new View())->render('errors/error', ['title' => 'Method not allowed', 'message' => 'This page cannot be opened this way.']);
                return;
            }
            throw new HttpException(404, 'The page you asked for does not exist.');
        }

        [$class, $action] = $this->routes[$method][$path];
        (new $class())->$action();
    }

    /** Base URL of the front controller, e.g. "/faculty-directory/public" or "". */
    public static function baseUrl(): string
    {
        return self::assetBase();
    }

    public static function assetBase(): string
    {
        $dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
        return rtrim($dir, '/');
    }

    private function stripBase(string $path): string
    {
        $base = self::baseUrl();
        if ($base !== '' && str_starts_with($path, $base)) {
            $path = substr($path, strlen($base));
        } elseif (str_ends_with($base, '/public')) {
            // Opened through the project folder (root .htaccess forwards to public/).
            $project = substr($base, 0, -strlen('/public'));
            if ($project !== '' && str_starts_with($path, $project)) {
                $path = substr($path, strlen($project));
            }
        }
        if (str_starts_with($path, '/index.php')) {
            $path = substr($path, strlen('/index.php'));
        }
        return $path === '' ? '/' : $path;
    }

    private function normalise(string $path): string
    {
        $path = '/' . trim($path, '/');
        return $path;
    }
}
