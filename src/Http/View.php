<?php

declare(strict_types=1);

namespace Okarabudka\AuthModule\Http;

use RuntimeException;

/**
 * Renders a template from templates/ inside the shared layout. Templates print values only through e().
 */
final class View
{
    private const string TEMPLATE_DIR = __DIR__ . '/../../templates';

    /**
     * @param array<string, mixed> $params
     */
    public static function render(string $template, string $title, array $params = []): string
    {
        $content = self::capture($template, $params);

        return self::capture('layout', ['title' => $title, 'content' => $content]);
    }

    public static function e(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /**
     * @param array<string, mixed> $params
     */
    private static function capture(string $template, array $params): string
    {
        $file = self::TEMPLATE_DIR . '/' . $template . '.php';
        if (!is_file($file)) {
            throw new RuntimeException(sprintf('Template "%s" not found.', $template));
        }

        ob_start();
        try {
            (static function (string $__file, array $__params): void {
                extract($__params);
                require $__file;
            })($file, $params);
        } catch (\Throwable $e) {
            ob_end_clean();
            throw $e;
        }

        return (string) ob_get_clean();
    }
}
