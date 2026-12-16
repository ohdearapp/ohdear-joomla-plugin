<?php

/**
 * @copyright   (C) 2026 Oh Dear
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

namespace OhDear\Component\OhDear\Administrator\HealthChecks;

use OhDear\Component\OhDear\Administrator\Store;
use Throwable;

defined('_JEXEC') or exit;

/**
 * Counts the updates Joomla has found for installed extensions, Joomla itself included. Joomla fills this list
 * when it looks for updates, so it is as fresh as the last update check.
 */
class ExtensionUpdatesCheck implements HealthCheckInterface
{
    use HealthCheckResult;

    public function name(): string
    {
        return 'ExtensionUpdates';
    }

    public function label(): string
    {
        return 'Extension Updates';
    }

    public function run(): array
    {
        try {
            $db = Store::db();
            $query = Store::query($db)
                ->select('COUNT(*)')
                ->from($db->quoteName('#__updates'))
                ->where($db->quoteName('extension_id').' > 0');
            $count = (int) $db->setQuery($query)->loadResult();

            return $this->buildResult(
                $count === 0 ? 'ok' : 'warning',
                "$count extensions have updates available.",
                "$count updates"
            );
        } catch (Throwable $e) {
            return $this->buildResult('warning', 'Error checking extension updates: '.$e->getMessage(), 'Error');
        }
    }
}
