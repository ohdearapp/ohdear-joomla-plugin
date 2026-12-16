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
 * Joomla's counterpart of WP Cron: the Scheduled Tasks added in Joomla 4.1. Warns when an enabled task is more
 * than 10 minutes past its next run, which means nothing is triggering the scheduler.
 */
class ScheduledTasksCheck implements HealthCheckInterface
{
    use HealthCheckResult;

    private const OVERDUE_AFTER_SECONDS = 600;

    public function name(): string
    {
        return 'ScheduledTasks';
    }

    public function label(): string
    {
        return 'Scheduled Tasks';
    }

    public function run(): array
    {
        try {
            $db = Store::db();
            $table = $db->replacePrefix('#__scheduler_tasks');
            if (! in_array($table, $db->getTableList(), true)) {
                return $this->buildResult('skipped', 'This Joomla version has no Scheduled Tasks.', 'Not available');
            }

            $query = Store::query($db)
                ->select($db->quoteName('next_execution'))
                ->from($db->quoteName('#__scheduler_tasks'))
                ->where($db->quoteName('state').' = 1');
            $nextRuns = $db->setQuery($query)->loadColumn() ?: [];

            if ($nextRuns === []) {
                return $this->buildResult('ok', 'No scheduled tasks are enabled.', 'No tasks');
            }

            $overdueBefore = time() - self::OVERDUE_AFTER_SECONDS;
            $overdue = array_filter($nextRuns, static function ($nextRun) use ($overdueBefore) {
                $timestamp = is_string($nextRun) && $nextRun !== '' ? strtotime($nextRun.' UTC') : false;

                return $timestamp !== false && $timestamp < $overdueBefore;
            });

            if ($overdue !== []) {
                return $this->buildResult(
                    'warning',
                    count($overdue).' of '.count($nextRuns).' scheduled tasks are overdue. Check that the lazy scheduler or a cron job triggers them.',
                    'Delayed'
                );
            }

            return $this->buildResult('ok', 'Scheduled tasks are running normally.', 'Running');
        } catch (Throwable $e) {
            return $this->buildResult('warning', 'Error checking scheduled tasks: '.$e->getMessage(), 'Error');
        }
    }
}
