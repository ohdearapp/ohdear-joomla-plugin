<?php

/**
 * @copyright   (C) 2026 Oh Dear
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

use OhDear\Component\OhDear\Administrator\Html;

defined('_JEXEC') or exit;

/**
 * Scheduled tasks: each task Oh Dear expects a ping from, and how it is doing.
 *
 * @var array $data
 */
use OhDear\Component\OhDear\Administrator\OverviewRows;

include __DIR__.'/../partials/check-page-head.php';

$tasks = array_values(array_filter($data['report'] ?? [], 'is_array'));
?>
<div class="ohdear-check-panels">
    <section class="ohdear-section">
        <h3 class="ohdear-check-section__title">Tasks</h3>
        <?php if ($tasks !== []) { ?>
            <table class="ohdear-table">
                <thead><tr><th>Task</th><th>Schedule</th><th>Last ping</th><th>Status</th></tr></thead>
                <tbody>
                <?php foreach ($tasks as $task) {
                    $failing = OverviewRows::taskIsFailing($task);
                    $waiting = empty($task['latest_result']);
                    $schedule = (string) ($task['human_readable_cron_expression'] ?? '');
                    if ($schedule === '' && ! empty($task['cron_expression'])) {
                        $schedule = (string) $task['cron_expression'];
                    } elseif ($schedule === '' && ! empty($task['frequency_in_minutes'])) {
                        $schedule = 'Every '.$task['frequency_in_minutes'].' minutes';
                    }
                    $lastPing = OverviewRows::timestamp($task['latest_ping_at'] ?? null);
                    ?>
                    <tr>
                        <td>
                            <strong><?php echo Html::e((string) ($task['name'] ?? '')); ?></strong>
                            <?php if (! empty($task['description'])) { ?>
                                <br /><span class="ohdear-subtle"><?php echo Html::e((string) $task['description']); ?></span>
                            <?php } ?>
                        </td>
                        <td><?php echo Html::e($schedule !== '' ? $schedule : '—'); ?></td>
                        <td><?php echo Html::e($lastPing !== null ? Html::timeDiff(min($lastPing, time()), time()).' ago' : 'Never'); ?></td>
                        <td>
                            <?php if ($failing) { ?>
                                <span class="ohdear-pill ohdear-pill--red"><?php echo Html::e(ucfirst((string) ($task['latest_result_label'] ?: 'failed'))); ?></span>
                            <?php } elseif ($waiting) { ?>
                                <span class="ohdear-subtle">Waiting for first ping</span>
                            <?php } else { ?>
                                On schedule
                            <?php } ?>
                        </td>
                    </tr>
                <?php } ?>
                </tbody>
            </table>
        <?php } elseif (empty($data['fetchError']) && $checkStatus['enabled']) { ?>
            <p class="ohdear-check-section__lead">No scheduled tasks yet. Add them in Oh Dear, then ping their URLs from your server.</p>
        <?php } else {
            $pageEmptyState('No scheduled tasks yet.');
        } ?>
    </section>
</div>
