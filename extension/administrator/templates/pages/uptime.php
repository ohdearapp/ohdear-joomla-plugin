<?php

/**
 * @copyright   (C) 2026 Oh Dear
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

use OhDear\Component\OhDear\Administrator\Html;

defined('_JEXEC') or exit;

/**
 * Uptime: how much of the past week and month the site was up, and the downtime periods behind it.
 *
 * @var array $data
 */
use OhDear\Component\OhDear\Administrator\OverviewRows;

include __DIR__.'/../partials/check-page-head.php';

$periods = array_values(array_filter($data['report'] ?? [], 'is_array'));
$now = time();
$duration = static function (int $seconds): string {
    if ($seconds < 60) {
        return $seconds.'s';
    }
    $hours = intdiv($seconds, 3600);
    $minutes = intdiv($seconds % 3600, 60);

    return $hours > 0 ? $hours.'h '.$minutes.'m' : $minutes.'m';
};
?>
<div class="ohdear-check-panels">
    <section class="ohdear-section">
        <h3 class="ohdear-check-section__title">Uptime</h3>
        <?php if (empty($data['fetchError']) && $checkStatus['enabled']) { ?>
            <dl class="ohdear-stats">
                <div><dt>Past 7 days</dt><dd><?php echo Html::e(OverviewRows::formatPercentage(OverviewRows::uptimePercentage($periods, $now - 7 * 86400, $now))); ?></dd></div>
                <div><dt>Past 30 days</dt><dd><?php echo Html::e(OverviewRows::formatPercentage(OverviewRows::uptimePercentage($periods, $now - 30 * 86400, $now))); ?></dd></div>
                <div><dt>Downtimes, 30 days</dt><dd><?php echo Html::e((string) count($periods)); ?></dd></div>
            </dl>
        <?php } ?>
    </section>

    <section class="ohdear-section">
        <h3 class="ohdear-check-section__title">Downtime in the past 30 days</h3>
        <?php if ($periods !== []) { ?>
            <table class="ohdear-table">
                <thead><tr><th>Went down</th><th>Came back up</th><th>Duration</th></tr></thead>
                <tbody>
                <?php foreach ($periods as $period) {
                    $start = OverviewRows::timestamp($period['started_at'] ?? null);
                    $end = OverviewRows::timestamp($period['ended_at'] ?? null);
                    ?>
                    <tr>
                        <td><?php echo Html::e($start !== null ? gmdate('M j, Y H:i', $start).' UTC' : '—'); ?></td>
                        <td><?php if ($end !== null) {
                            echo Html::e(gmdate('M j, Y H:i', $end).' UTC');
                        } else { ?><span class="ohdear-pill ohdear-pill--red">Still down</span><?php } ?></td>
                        <td><?php echo Html::e($start !== null ? $duration(max(0, ($end ?? $now) - $start)) : '—'); ?></td>
                    </tr>
                <?php } ?>
                </tbody>
            </table>
        <?php } elseif (empty($data['fetchError']) && $checkStatus['enabled']) { ?>
            <p class="ohdear-check-section__lead">No downtime in the past 30 days.</p>
        <?php } else {
            $pageEmptyState('No uptime data yet.');
        } ?>
    </section>
</div>
