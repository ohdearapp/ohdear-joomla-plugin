<?php

/**
 * @copyright   (C) 2026 Oh Dear
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

namespace OhDear\Component\OhDear\Administrator;

defined('_JEXEC') or exit;

/**
 * Simple PHP template renderer.
 */
class View
{
    private string $templateDir;

    public function __construct(string $templateDir)
    {
        $this->templateDir = rtrim($templateDir, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function render(string $template, array $data = []): void
    {
        $file = $this->templateDir.$template.'.php';

        if (! file_exists($file)) {
            Log::error("Template not found: {$file}");

            throw new \RuntimeException('An internal error occurred.', 500);
        }

        include $file;
    }
}
