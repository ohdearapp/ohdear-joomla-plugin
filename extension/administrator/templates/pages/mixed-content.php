<?php

/**
 * @copyright   (C) 2026 Oh Dear
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

use OhDear\Component\OhDear\Administrator\Html;

defined('_JEXEC') or exit;

use OhDear\Component\OhDear\Administrator\ViewHelpers;

/** @var array $data */
$hasMixedContentCheck = in_array('mixed_content', $data['availableChecks'] ?? [], true);
$mixed = $data['checks']['mixed_content'] ?? [];
$result = isset($mixed['result']) ? strtolower((string) $mixed['result']) : '';
$statusClass = $data['statusClass'];
$message = $data['statusMessage'];
$mixedContentCount = count($data['mixedContent'] ?? []);
$sectionTitle = 'Mixed content';
$sectionLead = $mixedContentCount > 0 ? 'These resources were loaded over HTTP on an HTTPS page.' : '';
?>

<?php
$checkStatus = [
    'title' => 'Mixed content',
    'statusClass' => $statusClass,
    'message' => (string) $message,
    'enabled' => $hasMixedContentCheck,
    'checkedAtLabel' => ViewHelpers::checkedAgoLabel($data['mixedContentRaw']['meta']['run_ended_at'] ?? null),
    'checkedAtTitle' => (string) ($data['mixedContentRaw']['meta']['run_ended_at'] ?? ''),
    'reportUrl' => ($data['monitorAppBase'] ?? '') !== '' ? $data['monitorAppBase'].'/check/mixed-content/report' : '',
    'recheckCheckId' => isset($data['checks']['mixed_content']['id']) ? Html::absint($data['checks']['mixed_content']['id']) : 0,
    'recheckTab' => 'mixed-content',
];
include __DIR__.'/../partials/check-status.php';
?>

<?php
// Notification modal logic
$dialogStatus = ViewHelpers::queryKey('recheck');
if ($dialogStatus) {
    $dialogIsOk = $dialogStatus === 'ok';
    $dialogTitle = $dialogIsOk ? 'Success' : 'Request failed';
    $dialogDescription = $dialogIsOk ? 'The Mixed Content check will run again soon.' : 'We couldn\'t request a new run right now. Please try again in a moment.';
    $dialogCleanParams = ['recheck'];
    include __DIR__.'/../partials/recheck-dialog.php';
} ?>

<div class="ohdear-check-panels">
    <section class="ohdear-section">
        <header class="ohdear-app-health__header">
            <div class="ohdear-app-health__header-text">
                <h3 class="ohdear-check-section__title"><?php echo Html::e($sectionTitle); ?></h3>
                <?php if ($sectionLead !== '') { ?>
                    <p class="ohdear-check-section__lead"><?php echo Html::e($sectionLead); ?></p>
                <?php } ?>
            </div>
            <?php if ($mixedContentCount > 0) { ?>
                <span class="ohdear-check-pill ohdear-check-pill--application-health"><?php echo Html::e($mixedContentCount.' found'); ?></span>
            <?php } ?>
        </header>

        <?php $foundOnUrlPartial = __DIR__.'/../partials/found-on-url.php'; ?>
        <?php if (! empty($data['mixedContent'])) { ?>
            <table class="ohdear-table">
                <thead>
                <tr>
                    <th>Tag</th>
                    <th>URL</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($data['mixedContent'] as $row) { ?>
                    <tr>
                        <td>
                            <code class="ohdear-inline-raw"><?php echo Html::e($row['element_name'] ?? '—'); ?></code>
                        </td>
                        <td><?php
                            $foundOnSource = (string) ($row['found_on_url'] ?? '');
                    $foundOnUrl = (string) ($row['mixed_content_url'] ?? '');
                    include $foundOnUrlPartial;
                    ?></td>
                    </tr>
                <?php } ?>
                </tbody>
            </table>
        <?php } elseif (! empty($data['fetchError'])) { ?>
            <div class="ohdear-alert ohdear-alert--warning">
                Could not load mixed content data from Oh Dear. Please try again later.
            </div>
        <?php } elseif (in_array($result, ['succeeded', 'ok', 'passed'], true)) { ?>
            <p class="ohdear-check-section__lead">No mixed content was found in the latest crawl.</p>
        <?php } else { ?>
            <p class="ohdear-check-section__lead">No mixed content data available yet.</p>
        <?php } ?>
    </section>
</div>
