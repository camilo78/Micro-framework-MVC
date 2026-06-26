<?php

declare(strict_types=1);

namespace Core;

/**
 * Renderizador de vistas minimalista basado en plantillas PHP puras,
 * output buffering y extract(). La notación de punto resuelve rutas
 * bajo app/Views.
 *
 *   usuarios.index  ->  app/Views/usuarios/index.php
 *
 * Una vista puede declarar su layout desde dentro de la plantilla con
 * $this->extend(). La vista renderizada queda disponible como $content
 * en el layout.
 */
final class View
{
    private const BASE_PATH = __DIR__ . '/../app/Views';

    private ?string $layout = null;

    public function render(string $view, array $data = []): string
    {
        // Las variables que define la plantilla hija (ej.: $title, $active)
        // se capturan para que fluyan al layout.
        $captured = [];
        $content = $this->renderFile($this->resolve($view), $data, $captured);

        if ($this->layout !== null) {
            $layout = $this->layout;
            $this->layout = null; // reset for safety

            return $this->renderFile(
                $this->resolve($layout),
                array_merge($data, $captured, ['content' => $content])
            );
        }

        return $content;
    }

    /**
     * Se llama desde dentro de una plantilla para declarar su layout:
     *   <?php $this->extend('layouts.app'); ?>
     */
    public function extend(string $layout): void
    {
        $this->layout = $layout;
    }

    /**
     * @param array<string, mixed> $captured Se rellena con las variables que
     *        definió la plantilla, para que el caller las reenvíe al layout.
     */
    private function renderFile(string $path, array $data, array &$captured = []): string
    {
        if (!is_file($path)) {
            throw new \RuntimeException("Vista no encontrada: {$path}");
        }

        extract($data, EXTR_SKIP);

        ob_start();
        include $path;
        $content = (string) ob_get_clean();

        // Todo lo que hay en scope excepto las variables locales de este método.
        $captured = array_diff_key(
            get_defined_vars(),
            ['path' => true, 'data' => true, 'captured' => true, 'content' => true]
        );

        return $content;
    }

    private function resolve(string $view): string
    {
        $relative = str_replace('.', DIRECTORY_SEPARATOR, $view);

        return self::BASE_PATH . DIRECTORY_SEPARATOR . $relative . '.php';
    }
}
