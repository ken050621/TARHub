<?php

declare(strict_types=1);

namespace App\Core;

use App\Security\CsrfGuard;
use App\Security\SessionManager;
use RuntimeException;

final class View
{
    public function __construct(
        private readonly string $viewsPath,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public function render(string $template, array $data = [], ?string $layout = 'layout/base'): string
    {
        $flashes = $data['flashes'] ?? SessionManager::consumeFlashes();
        $content = $this->renderPartial($template, array_merge($data, ['flashes' => $flashes]));

        if ($layout === null) {
            return $content;
        }

        return $this->renderPartial($layout, array_merge($data, [
            'content' => $content,
            'flashes' => $flashes,
        ]));
    }

    /**
     * @param array<string, mixed> $data
     */
    public function renderPartial(string $template, array $data = []): string
    {
        $file = $this->viewsPath . '/' . ltrim($template, '/') . '.php';
        if (!is_file($file)) {
            throw new RuntimeException("View template not found: {$template}");
        }

        $e = static fn (mixed $v): string => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $csrf = static fn (): string => CsrfGuard::token();
        $authUser = SessionManager::user();
        $flashes = $data['flashes'] ?? [];
        $view = $this;

        extract($data, EXTR_SKIP);

        ob_start();
        require $file;
        return (string) ob_get_clean();
    }
}
