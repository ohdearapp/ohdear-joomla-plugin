<?php

/**
 * @copyright   (C) 2026 Oh Dear
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

use OhDear\Component\OhDear\Administrator\Html;

defined('_JEXEC') or exit;

/**
 * DNS blocklist: whether the domain or its IP addresses are on a security blocklist.
 *
 * @var array $data
 */
include __DIR__.'/../partials/check-page-head.php';

$latest = is_array($data['report'][0] ?? null) ? $data['report'][0] : null;
$results = $latest !== null ? array_values(array_filter(is_array($latest['blocklist_results'] ?? null) ? $latest['blocklist_results'] : [], 'is_array')) : [];
// Listed first, then the ones that did not answer.
usort($results, static fn(array $a, array $b) => [empty($a['listed']), empty($a['timed_out'])] <=> [empty($b['listed']), empty($b['timed_out'])]);
$targets = $latest !== null
    ? array_values(array_unique(array_filter(array_merge([(string) ($latest['checked_domain'] ?? '')], array_map('strval', is_array($latest['resolved_ips'] ?? null) ? $latest['resolved_ips'] : [])))))
    : [];
?>
<div class="ohdear-check-panels">
    <section class="ohdear-section">
        <h3 class="ohdear-check-section__title">Blocklists</h3>
        <?php if ($targets !== []) { ?>
            <p class="ohdear-check-section__lead">Checked for <?php echo Html::e(implode(', ', $targets)); ?>.</p>
        <?php } ?>
        <?php if ($results !== []) { ?>
            <table class="ohdear-table">
                <thead><tr><th>Blocklist</th><th>Looked up</th><th>Result</th></tr></thead>
                <tbody>
                <?php foreach ($results as $result) { ?>
                    <tr>
                        <td><?php echo Html::e((string) ($result['provider'] ?? '')); ?></td>
                        <td><?php echo Html::e((string) ($result['query_target'] ?? '—')); ?></td>
                        <td>
                            <?php if (! empty($result['listed'])) { ?>
                                <span class="ohdear-pill ohdear-pill--red">Listed</span>
                                <?php if (! empty($result['reason'])) { ?>
                                    <span class="ohdear-subtle"><?php echo Html::e((string) $result['reason']); ?></span>
                                <?php } ?>
                            <?php } elseif (! empty($result['timed_out'])) { ?>
                                <span class="ohdear-subtle">Did not answer</span>
                            <?php } else { ?>
                                Not listed
                            <?php } ?>
                        </td>
                    </tr>
                <?php } ?>
                </tbody>
            </table>
        <?php } else {
            $pageEmptyState('No blocklist results yet.');
        } ?>
    </section>
</div>
