<?php

/**
 * @copyright   (C) 2026 Oh Dear
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

namespace OhDear\Component\OhDear\Administrator\HealthChecks;

use Joomla\CMS\Version;

defined('_JEXEC') or exit;

/**
 * Warns on Joomla 4, which stopped getting security fixes in October 2025.
 */
class JoomlaVersionCheck implements HealthCheckInterface
{
    use HealthCheckResult;

    public const MINIMUM_SUPPORTED = '5.0';

    public function name(): string
    {
        return 'JoomlaVersion';
    }

    public function label(): string
    {
        return 'Joomla Version';
    }

    public function run(): array
    {
        $version = (new Version())->getShortVersion();
        $ok = version_compare($version, self::MINIMUM_SUPPORTED, '>=');

        return $this->buildResult(
            $ok ? 'ok' : 'warning',
            "Running Joomla $version",
            $version
        );
    }
}
