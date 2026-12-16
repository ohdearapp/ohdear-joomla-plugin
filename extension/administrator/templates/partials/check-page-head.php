<?php

/**
 * @copyright   (C) 2026 Oh Dear
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

use OhDear\Component\OhDear\Administrator\Html;

defined('_JEXEC') or exit;

/**
 * The top of a check page: the status alert, worded like the check's row on the overview, and the recheck dialog.
 *
 * @var array $data Page data from Dashboard::renderTabContent().
 */
use OhDear\Component\OhDear\Administrator\ViewHelpers;

$pageType = (string) $data['checkType'];
$pageConfig = $data['checkConfig'];
$pageCheck = $data['checks'][$pageType] ?? [];
$pageVerdict = $data['verdict'] ?? null;
$pageEndedAt = is_string($pageCheck['endedAt'] ?? null) ? $pageCheck['endedAt'] : '';

$pageMessage = (string) $data['statusMessage'];
if (is_array($pageVerdict) && ($pageVerdict['headline'] ?? null) !== null) {
    $pageMessage = $pageVerdict['headline'].(($pageVerdict['details'] ?? '') !== '' ? '. '.$pageVerdict['details'] : '');
} elseif (is_array($pageVerdict) && ($pageVerdict['message'] ?? null) !== null) {
    $pageMessage = (string) $pageVerdict['message'];
}

$checkStatus = [
    'title' => $pageConfig['title'],
    'statusClass' => $data['statusClass'],
    'message' => $pageMessage,
    'enabled' => in_array($pageType, $data['availableChecks'] ?? [], true),
    'checkedAtLabel' => ViewHelpers::checkedAgoLabel($pageEndedAt),
    'checkedAtTitle' => $pageEndedAt,
    'reportUrl' => ($data['monitorAppBase'] ?? '') !== '' ? $data['monitorAppBase'].'/'.$pageConfig['report'] : '',
    'recheckCheckId' => isset($pageCheck['id']) ? Html::absint($pageCheck['id']) : 0,
    'recheckTab' => $pageConfig['tab'],
];
include __DIR__.'/check-status.php';

$dialogStatus = ViewHelpers::queryKey('recheck');
if ($dialogStatus) {
    $dialogIsOk = $dialogStatus === 'ok';
    $dialogTitle = $dialogIsOk ? 'Success' : 'Request failed';
    $dialogDescription = $dialogIsOk ? 'The '.$pageConfig['title'].' check will run again soon.' : 'We couldn\'t request a new run right now. Please try again in a moment.';
    $dialogCleanParams = ['recheck'];
    include __DIR__.'/recheck-dialog.php';
}

/**
 * What to say when a page has no report to show: the fetch failed, the check is off, or there is nothing yet.
 */
$pageEmptyState = static function (string $nothingYet) use ($data, $checkStatus): void {
    if (! empty($data['fetchError'])) {
        // A 422 is Oh Dear saying there is nothing to show yet, like "This site does not have a sitemap".
        $apiMessage = null;
        if (is_array($data['reportRaw'] ?? null) && ($data['reportRaw']['status'] ?? null) === 422 && is_string($data['reportRaw']['body'] ?? null)) {
            $decoded = json_decode($data['reportRaw']['body'], true);
            $apiMessage = is_array($decoded) && is_string($decoded['message'] ?? null) ? $decoded['message'] : $data['reportRaw']['body'];
        }
        if (is_string($apiMessage) && $apiMessage !== '' && strlen($apiMessage) < 160) {
            echo '<p class="ohdear-check-section__lead">'.Html::e($apiMessage).'</p>';

            return;
        }
        echo '<div class="ohdear-alert ohdear-alert--warning">Could not load this report from Oh Dear. Please try again later.</div>';

        return;
    }
    if (! $checkStatus['enabled']) {
        echo '<p class="ohdear-check-section__lead">Enable this check on the overview to see its report here.</p>';

        return;
    }
    echo '<p class="ohdear-check-section__lead">'.Html::e($nothingYet).'</p>';
};
