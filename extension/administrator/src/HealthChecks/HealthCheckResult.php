<?php

/**
 * @copyright   (C) 2026 Oh Dear
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

namespace OhDear\Component\OhDear\Administrator\HealthChecks;

defined('_JEXEC') or exit;

trait HealthCheckResult
{
    /**
     * @return array{name: string, label: string, status: string,
     *               notificationMessage: string, shortSummary: string, meta: array<empty>}
     */
    private function buildResult(string $status, string $message, string $summary): array
    {
        return [
            'name' => $this->name(),
            'label' => $this->label(),
            'status' => $status,
            'notificationMessage' => $message,
            'shortSummary' => $summary,
            'meta' => [],
        ];
    }
}
