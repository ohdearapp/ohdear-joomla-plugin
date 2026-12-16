<?php

/**
 * @copyright   (C) 2026 Oh Dear
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

namespace OhDear\Component\OhDear\Administrator\HealthChecks;

defined('_JEXEC') or exit;

interface HealthCheckInterface
{
    public function name(): string;

    public function label(): string;

    /**
     * @return array{name: string, label: string, status: string,
     *               notificationMessage: string, shortSummary: string, meta: array}
     */
    public function run(): array;
}
