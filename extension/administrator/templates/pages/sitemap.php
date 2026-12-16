<?php

/**
 * @copyright   (C) 2026 Oh Dear
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

use OhDear\Component\OhDear\Administrator\Html;

defined('_JEXEC') or exit;

use OhDear\Component\OhDear\Administrator\OverviewRows;

/**
 * Sitemap: what Oh Dear found in the site's sitemaps, and any issues with them.
 *
 * @var array $data
 */
include __DIR__.'/../partials/check-page-head.php';

$report = is_array($data['report'] ?? null) ? $data['report'] : [];
$issues = array_values(array_filter(is_array($report['issues'] ?? null) ? $report['issues'] : [], 'is_array'));
$sitemaps = array_values(array_filter(is_array($report['sitemaps'] ?? null) ? $report['sitemaps'] : [], 'is_array'));
?>
<div class="ohdear-check-panels">
    <section class="ohdear-section">
        <h3 class="ohdear-check-section__title">Sitemaps</h3>
        <?php if ($report !== []) { ?>
            <dl class="ohdear-stats">
                <div><dt>URLs</dt><dd><?php echo Html::e(number_format((int) ($report['totalUrlCount'] ?? 0), 0, '.', ' ')); ?></dd></div>
                <div><dt>Sitemaps</dt><dd><?php echo Html::e((string) count($sitemaps)); ?></dd></div>
                <div><dt>Issues</dt><dd><?php echo Html::e((string) count($issues)); ?></dd></div>
            </dl>
            <?php if ($sitemaps !== []) { ?>
                <table class="ohdear-table">
                    <thead><tr><th>Sitemap</th><th>URLs</th><th>Issues</th></tr></thead>
                    <tbody>
                    <?php foreach ($sitemaps as $sitemap) { ?>
                        <tr>
                            <td><a href="<?php echo Html::url((string) ($sitemap['url'] ?? '')); ?>" target="_blank" rel="noopener noreferrer"><?php echo Html::e((string) ($sitemap['url'] ?? '')); ?></a></td>
                            <td><?php echo Html::e((string) ($sitemap['urlCount'] ?? 0)); ?></td>
                            <td><?php echo Html::e((string) count(is_array($sitemap['issues'] ?? null) ? $sitemap['issues'] : [])); ?></td>
                        </tr>
                    <?php } ?>
                    </tbody>
                </table>
            <?php } ?>
        <?php } else {
            $pageEmptyState('No sitemap results yet.');
        } ?>
    </section>

    <?php if ($issues !== []) { ?>
        <section class="ohdear-section">
            <h3 class="ohdear-check-section__title">Issues</h3>
            <table class="ohdear-table">
                <thead><tr><th>Issue</th><th>URL</th></tr></thead>
                <tbody>
                <?php foreach ($issues as $issue) { ?>
                    <tr>
                        <td>
                            <strong><?php echo Html::e(OverviewRows::sitemapIssueTitle($issue)); ?></strong>
                            <?php if (! empty($issue['description'])) { ?>
                                <br /><span class="ohdear-subtle"><?php echo Html::e((string) $issue['description']); ?></span>
                            <?php } elseif (isset($issue['responseCode'])) { ?>
                                <br /><span class="ohdear-subtle">Responded with <?php echo Html::e((string) $issue['responseCode']); ?></span>
                            <?php } ?>
                        </td>
                        <td class="ohdear-break"><?php echo Html::e((string) ($issue['url'] ?? '—')); ?></td>
                    </tr>
                <?php } ?>
                </tbody>
            </table>
        </section>
    <?php } ?>
</div>
