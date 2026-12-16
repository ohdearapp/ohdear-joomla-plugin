<?php

/**
 * @copyright   (C) 2026 Oh Dear
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

use OhDear\Component\OhDear\Administrator\Html;

defined('_JEXEC') or exit;

/**
 * Domain: when the domain name expires, and what the registry says about it.
 *
 * @var array $data
 */
use OhDear\Component\OhDear\Administrator\OverviewRows;

include __DIR__.'/../partials/check-page-head.php';

$report = is_array($data['report'] ?? null) ? $data['report'] : [];
$statuses = array_keys(array_filter(is_array($report['domain_statuses'] ?? null) ? $report['domain_statuses'] : []));
$date = static function (mixed $value): string {
    $timestamp = OverviewRows::timestamp($value);

    return $timestamp !== null ? gmdate('M j, Y', $timestamp) : '—';
};
?>
<div class="ohdear-check-panels">
    <section class="ohdear-section">
        <h3 class="ohdear-check-section__title">Registration</h3>
        <?php if ($report !== []) { ?>
            <dl class="ohdear-details">
                <dt>Expires</dt><dd><?php echo Html::e($date($report['expires_at'] ?? null)); ?></dd>
                <dt>Registered</dt><dd><?php echo Html::e($date($report['registered_at'] ?? null)); ?></dd>
                <dt>Last changed</dt><dd><?php echo Html::e($date($report['last_changed_at'] ?? null)); ?></dd>
                <?php if ($statuses !== []) { ?>
                    <dt>Status</dt>
                    <dd><?php foreach ($statuses as $status) { ?><code class="ohdear-inline-raw"><?php echo Html::e((string) $status); ?></code> <?php } ?></dd>
                <?php } ?>
            </dl>
        <?php } else {
            $pageEmptyState('No domain data yet.');
        } ?>
    </section>
</div>
