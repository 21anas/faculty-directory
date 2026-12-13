<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Renders a PHP template inside the main layout (the V in MVC).
 * Templates only display data; they never query the database.
 */
final class View
{
    public function render(string $template, array $data = [], string $layout = 'layouts/main'): void
    {
        $content = $this->capture($template, $data);
        echo $this->capture($layout, $data + ['content' => $content]);
    }

    private function capture(string $__template, array $__vars): string
    {
        $__file = BASE_PATH . '/app/Views/' . $__template . '.php';
        if (!is_file($__file)) {
            throw new \RuntimeException("View not found: $__template");
        }
        // Variable names start with "__" so template data such as $data or $title never clash with them.
        extract($__vars, EXTR_SKIP);
        ob_start();
        require $__file;
        return (string) ob_get_clean();
    }
}
