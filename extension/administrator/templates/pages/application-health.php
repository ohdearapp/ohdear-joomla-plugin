<?php

/**
 * @copyright   (C) 2026 Oh Dear
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

use OhDear\Component\OhDear\Administrator\Html;
use OhDear\Component\OhDear\Administrator\ViewHelpers;

defined('_JEXEC') or exit;

/** @var array $data */
$hasHealthCheck = in_array('application_health', $data['availableChecks'] ?? [], true);
$health = $data['checks']['application_health'] ?? [];
$result = isset($health['result']) ? strtolower((string) $health['result']) : '';
$statusClass = $data['statusClass'];
$message = $data['statusMessage'];
$applicationHealthChecks = $data['applicationHealthChecks'] ?? [];
$hasHealthResults = ! empty($applicationHealthChecks);
$checkedAtTitle = '';

foreach ($applicationHealthChecks as $check) {
    $candidate = $check['latest_run_ended_at'] ?? $check['updated_at'] ?? '';

    if (! is_string($candidate) || trim($candidate) === '') {
        continue;
    }

    if ($checkedAtTitle === '' || strtotime($candidate) > strtotime($checkedAtTitle)) {
        $checkedAtTitle = $candidate;
    }
}

$checkedAtLabel = '';
if ($checkedAtTitle !== '') {
    $checkedAtTimestamp = strtotime($checkedAtTitle);

    if ($checkedAtTimestamp !== false) {
        $currentTimestamp = time();
        $checkedAtLabel = 'Checked '.Html::timeDiff(min($checkedAtTimestamp, $currentTimestamp), $currentTimestamp).' ago';
    }
}

$sectionTitle = $hasHealthResults ? 'Latest health check results' : 'Health checks';
$sectionLead = $hasHealthResults ? 'These checks ran on your server.' : '';
?>

<?php
$checkStatus = [
    'title' => 'Application health',
    'statusClass' => $statusClass,
    'message' => (string) $message,
    'enabled' => $hasHealthCheck,
    'checkedAtLabel' => $checkedAtLabel,
    'checkedAtTitle' => $checkedAtTitle,
    'reportUrl' => ($data['monitorAppBase'] ?? '') !== '' ? $data['monitorAppBase'].'/check/application-health/run' : '',
    'recheckCheckId' => isset($data['checks']['application_health']['id']) ? Html::absint($data['checks']['application_health']['id']) : 0,
    'recheckTab' => 'application-health',
];
include __DIR__.'/../partials/check-status.php';
?>

<?php
// Notification modal for recheck
$dialogStatus = ViewHelpers::queryKey('recheck');
if ($dialogStatus) {
    $dialogIsOk = $dialogStatus === 'ok';
    $dialogTitle = $dialogIsOk ? 'Success' : 'Request failed';
    $dialogDescription = $dialogIsOk ? 'The Application Health check will run again soon.' : 'We couldn\'t request a new run right now. Please try again in a moment.';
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
        </header>

        <?php if ($hasHealthResults) { ?>
            <table class="ohdear-table">
                <thead>
                <tr>
                    <th>Name</th>
                    <th>Status</th>
                    <th>Summary</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($applicationHealthChecks as $check) {
                    $status = strtolower($check['status'] ?? '');
                    $statusLabel = match ($status) {
                        'ok', 'succeeded' => 'Ok',
                        'warning', 'degraded' => 'Warning',
                        'failed', 'crashed', 'error' => 'Error',
                        'pending', 'queued', 'running' => 'Pending',
                        default => ucfirst($status ?: 'Unknown'),
                    };
                    $statusPillClass = match ($status) {
                        'ok', 'succeeded' => 'ohdear-health-status-pill--ok',
                        'warning', 'degraded' => 'ohdear-health-status-pill--warning',
                        'failed', 'crashed', 'error' => 'ohdear-health-status-pill--error',
                        default => 'ohdear-health-status-pill--pending',
                    };
                    ?>
                    <tr>
                        <td>
                            <?php echo Html::e($check['label'] ?? $check['name'] ?? 'Unknown'); ?>
                        </td>
                        <td>
                            <span class="ohdear-health-status-pill <?php echo Html::e($statusPillClass); ?>">
                                <?php echo Html::e($statusLabel); ?>
                            </span>
                        </td>
                        <td>
                            <?php echo Html::e($check['short_summary'] ?? $check['message'] ?? ''); ?>
                        </td>
                    </tr>
                <?php } ?>
                </tbody>
            </table>
        <?php } elseif (! empty($data['fetchError'])) { ?>
            <div class="ohdear-alert ohdear-alert--warning">
                Could not load application health data from Oh Dear. Please try again later.
            </div>
        <?php } elseif ($hasHealthCheck && $result !== 'pending') { ?>
            <p class="ohdear-check-section__lead">No specific health check results found yet.</p>
        <?php } ?>
    </section>
</div>

