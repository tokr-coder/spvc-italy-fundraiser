<?php
declare(strict_types=1);

namespace App;

final class View
{
    public static function render(string $template, array $data = [], string $layout = 'public'): void
    {
        extract($data, EXTR_SKIP);
        $templateFile = APP_ROOT . '/views/' . $template . '.php';
        if (!is_file($templateFile)) {
            throw new \RuntimeException('Missing view: ' . $template);
        }
        ob_start();
        require $templateFile;
        $content = ob_get_clean();
        if ($layout === '') {
            echo $content;
            return;
        }
        require APP_ROOT . '/views/layouts/' . $layout . '.php';
    }

    public static function partial(string $template, array $data = []): void
    {
        extract($data, EXTR_SKIP);
        require APP_ROOT . '/views/' . $template . '.php';
    }
}
