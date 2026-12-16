<?php

/**
 * @copyright   (C) 2026 Oh Dear
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

use OhDear\Component\OhDear\Administrator\Html;

defined('_JEXEC') or exit;

/** @var array $data */
use OhDear\Component\OhDear\Administrator\ViewHelpers;

$hasLighthouseCheck = in_array('lighthouse', $data['availableChecks'] ?? [], true);
$statusClass = $data['statusClass'] ?? 'ohdear-status--pending';
$report = is_array($data['lighthouseReport'] ?? null) ? $data['lighthouseReport'] : [];
$issues = is_array($report['issues'] ?? null) ? $report['issues'] : [];
$statusMessage = $data['statusMessage'] ?? null;
$categoryCards = [
    [
        'key' => 'performance',
        'label' => 'Performance',
        'score' => $report['performance_score'] ?? null,
        'issue' => ViewHelpers::findLighthouseIssue($issues, 'category', 'performance'),
    ],
    [
        'key' => 'accessibility',
        'label' => 'Accessibility',
        'score' => $report['accessibility_score'] ?? null,
        'issue' => ViewHelpers::findLighthouseIssue($issues, 'category', 'accessibility'),
    ],
    [
        'key' => 'best-practices',
        'label' => 'Best Practices',
        'score' => $report['best_practices_score'] ?? null,
        'issue' => ViewHelpers::findLighthouseIssue($issues, 'category', 'best-practices'),
    ],
    [
        'key' => 'seo',
        'label' => 'SEO',
        'score' => $report['seo_score'] ?? null,
        'issue' => ViewHelpers::findLighthouseIssue($issues, 'category', 'seo'),
    ],
];

if (array_key_exists('progressive_web_app_score', $report) && $report['progressive_web_app_score'] !== null) {
    $categoryCards[] = [
        'key' => 'pwa',
        'label' => 'PWA',
        'score' => $report['progressive_web_app_score'],
        'issue' => null,
    ];
}

$metricCards = [
    [
        'key' => 'first-contentful-paint',
        'attribute' => 'first_contentful_paint_in_ms',
        'label' => 'First contentful paint',
        'description' => 'Marks the time at which the first text or image is painted.',
        'decimals' => 0,
        'unit' => 'ms',
        'issue' => ViewHelpers::findLighthouseIssue($issues, 'metric', 'first-contentful-paint'),
    ],
    [
        'key' => 'speed-index',
        'attribute' => 'speed_index_in_ms',
        'label' => 'Speed index',
        'description' => 'Shows how quickly the contents of a page are visibly populated.',
        'decimals' => 0,
        'unit' => 'ms',
        'issue' => ViewHelpers::findLighthouseIssue($issues, 'metric', 'speed-index'),
    ],
    [
        'key' => 'interactive',
        'attribute' => 'time_to_interactive_in_ms',
        'label' => 'Interactive',
        'description' => 'The amount of time it takes for the page to become fully interactive.',
        'decimals' => 0,
        'unit' => 'ms',
        'issue' => ViewHelpers::findLighthouseIssue($issues, 'metric', 'interactive'),
    ],
    [
        'key' => 'largest-contentful-paint',
        'attribute' => 'largest_contentful_paint_in_ms',
        'label' => 'Largest contentful paint',
        'description' => 'Marks the time at which the largest text or image is painted.',
        'decimals' => 0,
        'unit' => 'ms',
        'issue' => ViewHelpers::findLighthouseIssue($issues, 'metric', 'largest-contentful-paint'),
    ],
    [
        'key' => 'total-blocking-time',
        'attribute' => 'total_blocking_time_in_ms',
        'label' => 'Total blocking time',
        'description' => 'The total time between FCP and interactive where the main thread was blocked.',
        'decimals' => 0,
        'unit' => 'ms',
        'issue' => ViewHelpers::findLighthouseIssue($issues, 'metric', 'total-blocking-time'),
    ],
    [
        'key' => 'cumulative-layout-shift',
        'attribute' => 'cumulative_layout_shift',
        'label' => 'Cumulative layout shift',
        'description' => 'Measures unexpected movement of visible elements within the viewport.',
        'decimals' => 2,
        'unit' => '',
        'issue' => ViewHelpers::findLighthouseIssue($issues, 'metric', 'cumulative-layout-shift'),
    ],
];

$issueMessages = array_values(array_filter(array_map(
    static fn($issue) => is_array($issue) && isset($issue['message']) && is_string($issue['message']) ? $issue['message'] : null,
    $issues
)));
$checkedAtTitle = isset($report['created_at']) && is_string($report['created_at']) ? trim($report['created_at']) : '';
$checkedAtLabel = $checkedAtTitle !== '' ? 'Checked '.$checkedAtTitle : '';

if ($checkedAtTitle !== '') {
    $createdAtTimestamp = strtotime($checkedAtTitle);

    if ($createdAtTimestamp !== false) {
        $currentTimestamp = time();
        $checkedAtLabel = 'Checked '.Html::timeDiff(min($createdAtTimestamp, $currentTimestamp), $currentTimestamp).' ago';
    }
}
?>

<?php
$checkStatus = [
    'title' => 'Lighthouse',
    'statusClass' => $statusClass,
    'message' => is_string($statusMessage) ? $statusMessage : '',
    'enabled' => $hasLighthouseCheck,
    'items' => $issueMessages,
    'checkedAtLabel' => $checkedAtLabel,
    'checkedAtTitle' => $checkedAtTitle,
    'reportUrl' => ($data['monitorAppBase'] ?? '') !== '' ? $data['monitorAppBase'].'/check/lighthouse/latest' : '',
    'recheckCheckId' => isset($data['checks']['lighthouse']['id']) ? Html::absint($data['checks']['lighthouse']['id']) : 0,
    'recheckTab' => 'lighthouse',
];
include __DIR__.'/../partials/check-status.php';
?>

<?php
// Notification modal for recheck
$dialogStatus = ViewHelpers::queryKey('recheck');
if ($dialogStatus) {
    $dialogIsOk = $dialogStatus === 'ok';
    $dialogTitle = $dialogIsOk ? 'Success' : 'Request failed';
    $dialogDescription = $dialogIsOk ? 'The Lighthouse check will run again soon.' : 'We couldn\'t request a new run right now. Please try again in a moment.';
    $dialogCleanParams = ['recheck'];
    include __DIR__.'/../partials/recheck-dialog.php';
} ?>

<?php if ($report !== []) { ?>
    <div class="ohdear-lighthouse-panels">
        <section class="ohdear-section">
            <div class="ohdear-lighthouse-section__head">
                <h3 class="ohdear-lighthouse-section__title">Scores</h3>
                <p class="ohdear-check-section__lead">Lighthouse scores for each category, out of 100.</p>
            </div>

            <div class="ohdear-lighthouse-scores">
                <?php foreach ($categoryCards as $card) { ?>
                    <?php
                        $score = isset($card['score']) ? (float) $card['score'] : null;
                    $scoreValue = $score === null ? '?' : (string) round($score);
                    $ringScore = $score === null ? 0 : max(0, min(100, (int) round($score)));
                    $scoreColor = ViewHelpers::getScoreColor($score);
                    $scoreFillColor = ViewHelpers::getScoreFillColor($score);
                    $issueLabel = ViewHelpers::buildLighthouseIssueLabel($card['issue']);
                    ?>
                    <article class="ohdear-lighthouse-score-card">
                        <div
                            class="ohdear-lighthouse-score-ring"
                            style="--score-color: <?php echo Html::e($scoreColor); ?>; --score-fill-color: <?php echo Html::e($scoreFillColor); ?>;"
                        >
                            <div class="ohdear-lighthouse-score-ring__surface">
                                <span class="ohdear-lighthouse-score-ring__value"><?php echo Html::e($scoreValue); ?></span>
                            </div>
                            <svg viewBox="0 0 36 36" class="ohdear-lighthouse-score-ring__chart" aria-hidden="true">
                                <?php if ($score !== null) { ?>
                                    <path
                                        class="ohdear-lighthouse-score-ring__circle"
                                        d="M18 2.0845 a 15.9155 15.9155 0 0 1 0 31.831 a 15.9155 15.9155 0 0 1 0 -31.831"
                                        fill="none"
                                        stroke-dasharray="<?php echo Html::e($ringScore.', 100'); ?>"
                                    />
                                <?php } ?>
                            </svg>
                        </div>
                        <div class="ohdear-lighthouse-score-card__label"><?php echo Html::e($card['label']); ?></div>
                        <?php if (is_string($issueLabel) && $issueLabel !== '') { ?>
                            <span class="ohdear-lighthouse-pill ohdear-lighthouse-pill--danger"><?php echo Html::e($issueLabel); ?></span>
                        <?php } ?>
                    </article>
                <?php } ?>
            </div>
        </section>

        <section class="ohdear-section">
            <div class="ohdear-lighthouse-section__head">
                <h3 class="ohdear-lighthouse-section__title">Metrics</h3>
                <p class="ohdear-check-section__lead">Badges mark values past your notification thresholds.</p>
            </div>

            <div class="ohdear-lighthouse-metrics-grid">
                <?php foreach ($metricCards as $metric) { ?>
                    <?php
                    $value = isset($report[$metric['attribute']]) ? (float) $report[$metric['attribute']] : null;
                    $issueLabel = ViewHelpers::buildLighthouseIssueLabel($metric['issue'], $metric['unit'], $metric['decimals']);
                    $hasIssue = is_array($metric['issue']);
                    ?>
                    <article class="ohdear-lighthouse-metric-card">
                        <div class="ohdear-lighthouse-metric-card__marker <?php echo $hasIssue ? 'is-danger' : 'is-ok'; ?>" aria-hidden="true"></div>
                        <div class="ohdear-lighthouse-metric-card__content">
                            <div class="ohdear-lighthouse-metric-card__label-row">
                                <div class="ohdear-lighthouse-metric-card__label"><?php echo Html::e($metric['label']); ?></div>
                                <span
                                    class="ohdear-lighthouse-help"
                                    aria-label="<?php echo Html::e($metric['description']); ?>"
                                    title="<?php echo Html::e($metric['description']); ?>"
                                >
                                    <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                        <path fill-rule="evenodd" d="M18 10A8 8 0 1 1 2 10a8 8 0 0 1 16 0ZM9 7a1 1 0 1 1 2 0c0 .617-.246.925-.664 1.267l-.17.136C9.55 8.89 9 9.34 9 10v.5a1 1 0 1 0 2 0v-.17c.02-.04.087-.125.434-.409l.193-.157C12.408 9.126 13 8.379 13 7a3 3 0 1 0-6 0 1 1 0 1 0 2 0Zm1 8a1.25 1.25 0 1 0 0-2.5A1.25 1.25 0 0 0 10 15Z" clip-rule="evenodd" />
                                    </svg>
                                </span>
                            </div>
                            <div class="ohdear-lighthouse-metric-card__value <?php echo $hasIssue ? 'is-danger' : 'is-ok'; ?>">
                                <?php echo Html::e(ViewHelpers::formatLighthouseMetricValue($value, $metric['decimals'], $metric['unit'])); ?>
                            </div>
                            <?php if (is_string($issueLabel) && $issueLabel !== '') { ?>
                                <span class="ohdear-lighthouse-pill ohdear-lighthouse-pill--danger"><?php echo Html::e($issueLabel); ?></span>
                            <?php } ?>
                        </div>
                    </article>
                <?php } ?>
            </div>
        </section>

    </div>
<?php } else { ?>
    <div class="ohdear-section">
        <?php if (! empty($data['fetchError'])) { ?>
            <div class="ohdear-alert ohdear-alert--warning">
                Could not load Lighthouse data from Oh Dear. Please try again later.
            </div>
        <?php } else { ?>
            <div class="ohdear-empty-state">
                <p>No Lighthouse report data available yet. Request a recheck or wait for the next scheduled crawl.</p>
            </div>
        <?php } ?>
    </div>
<?php } ?>
