<?php

/**
 * @copyright   (C) 2026 Oh Dear
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

use OhDear\Component\OhDear\Administrator\Html;

defined('_JEXEC') or exit;

/**
 * Open ports: which TCP ports Oh Dear found open in the latest scan, and any change it did not expect.
 *
 * @var array $data
 */
use OhDear\Component\OhDear\Administrator\OverviewRows;

include __DIR__.'/../partials/check-page-head.php';

$latest = is_array($data['report'][0] ?? null) ? $data['report'][0] : null;
$openPorts = $latest !== null ? array_map('intval', is_array($latest['open_ports'] ?? null) ? $latest['open_ports'] : []) : [];
$issues = $latest !== null ? array_values(array_filter(is_array($latest['issues'] ?? null) ? $latest['issues'] : [], 'is_array')) : [];
?>
<div class="ohdear-check-panels">
    <?php if ($issues !== []) { ?>
        <section class="ohdear-section">
            <h3 class="ohdear-check-section__title">Changes</h3>
            <ul class="ohdear-checklist">
                <?php foreach ($issues as $issue) { ?>
                    <li class="is-failed"><span class="ohdear-status-dot ohdear-status--err" aria-hidden="true"></span><?php echo Html::e(OverviewRows::issueText($issue)); ?></li>
                <?php } ?>
            </ul>
        </section>
    <?php } ?>

    <section class="ohdear-section">
        <h3 class="ohdear-check-section__title">Open ports</h3>
        <?php if ($latest !== null) { ?>
            <p class="ohdear-check-section__lead">
                Scanned <?php echo Html::e((string) ($latest['scanned_host'] ?? '')); ?>
                <?php if (! empty($latest['resolved_ip'])) { ?>(<?php echo Html::e((string) $latest['resolved_ip']); ?>)<?php } ?>.
            </p>
            <?php if ($openPorts !== []) { ?>
                <ul class="ohdear-port-list">
                    <?php foreach ($openPorts as $port) { ?>
                        <li><code class="ohdear-inline-raw"><?php echo Html::e(OverviewRows::formatPort($port)); ?></code></li>
                    <?php } ?>
                </ul>
            <?php } else { ?>
                <p class="ohdear-check-section__lead">No open ports found.</p>
            <?php } ?>
        <?php } else {
            $pageEmptyState('No port scan yet.');
        } ?>
    </section>
</div>
