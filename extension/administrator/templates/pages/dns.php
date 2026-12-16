<?php

/**
 * @copyright   (C) 2026 Oh Dear
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

use OhDear\Component\OhDear\Administrator\Html;

defined('_JEXEC') or exit;

/**
 * DNS: the records Oh Dear found in the latest lookup, and any problems with them.
 *
 * @var array $data
 */
use OhDear\Component\OhDear\Administrator\OverviewRows;

include __DIR__.'/../partials/check-page-head.php';

$latest = is_array($data['report'][0] ?? null) ? $data['report'][0] : null;
$records = $latest !== null ? array_values(array_filter(is_array($latest['dns_records'] ?? null) ? $latest['dns_records'] : [], 'is_array')) : [];
$issues = $latest !== null ? array_values(array_filter(is_array($latest['issues'] ?? null) ? $latest['issues'] : [], 'is_array')) : [];
$nameservers = $latest !== null ? array_filter(is_array($latest['authoritative_nameservers'] ?? null) ? $latest['authoritative_nameservers'] : [], 'is_string') : [];
?>
<div class="ohdear-check-panels">
    <?php if ($issues !== []) { ?>
        <section class="ohdear-section">
            <h3 class="ohdear-check-section__title">Problems</h3>
            <ul class="ohdear-checklist">
                <?php foreach ($issues as $issue) { ?>
                    <li class="is-failed"><span class="ohdear-status-dot ohdear-status--err" aria-hidden="true"></span><?php echo Html::e(OverviewRows::issueText($issue)); ?></li>
                <?php } ?>
            </ul>
        </section>
    <?php } ?>

    <section class="ohdear-section">
        <h3 class="ohdear-check-section__title">Records</h3>
        <?php if ($nameservers !== []) { ?>
            <p class="ohdear-check-section__lead">Authoritative nameservers: <?php echo Html::e(implode(', ', $nameservers)); ?></p>
        <?php } ?>
        <?php if ($records !== []) { ?>
            <table class="ohdear-table">
                <thead><tr><th>Type</th><th>Host</th><th>Value</th><th>TTL</th></tr></thead>
                <tbody>
                <?php foreach ($records as $record) { ?>
                    <tr>
                        <td><code class="ohdear-inline-raw"><?php echo Html::e((string) ($record['type'] ?? '')); ?></code></td>
                        <td><?php echo Html::e((string) ($record['host'] ?? '')); ?></td>
                        <td class="ohdear-break"><?php echo Html::e(OverviewRows::dnsRecordValue($record)); ?></td>
                        <td><?php echo Html::e((string) ($record['ttl'] ?? '')); ?></td>
                    </tr>
                <?php } ?>
                </tbody>
            </table>
        <?php } else {
            $pageEmptyState('No DNS records yet.');
        } ?>
    </section>
</div>
