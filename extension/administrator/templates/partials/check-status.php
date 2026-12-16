<?php

/**
 * @copyright   (C) 2026 Oh Dear
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

use OhDear\Component\OhDear\Administrator\Html;

defined('_JEXEC') or exit;

/**
 * The status block at the top of a check page, styled like the alert on a check report in the Oh Dear app:
 * a tinted box with an icon, the status, optional issue lines, actions, and when the check last ran.
 *
 * @var array{
 *     title: string,
 *     statusClass: string,
 *     message: string,
 *     enabled: bool,
 *     items?: list<string>,
 *     checkedAtLabel?: string,
 *     checkedAtTitle?: string,
 *     reportUrl?: string,
 *     recheckCheckId: int,
 *     recheckTab: string
 * } $checkStatus
 * @var array $data Page data, passed on to the recheck button.
 */
use OhDear\Component\OhDear\Administrator\ViewHelpers;

$checkStatusEnabled = $checkStatus['enabled'];
$checkStatusType = $checkStatusEnabled ? ViewHelpers::alertTypeForStatusClass($checkStatus['statusClass']) : 'info';
$checkStatusMessage = $checkStatusEnabled ? $checkStatus['message'] : 'This check is not enabled on this monitor in Oh Dear.';
$checkStatusItems = $checkStatusEnabled ? ($checkStatus['items'] ?? []) : [];
$checkStatusCheckedAt = $checkStatus['checkedAtLabel'] ?? '';
$checkStatusReportUrl = $checkStatus['reportUrl'] ?? '';
$recheckCheckId = $checkStatus['recheckCheckId'];
$recheckTab = $checkStatus['recheckTab'];
?>
<section class="ohdear-section ohdear-section--status">
    <div class="ohdear-alert ohdear-alert--<?php echo Html::e($checkStatusType); ?> ohdear-alert--with-icon">
        <span class="ohdear-alert__icon" aria-hidden="true"></span>
        <div class="ohdear-alert__body">
            <h2 class="ohdear-alert__title"><?php echo Html::e($checkStatus['title']); ?></h2>
            <?php if ($checkStatusMessage !== '') { ?>
                <p class="ohdear-alert__text"><?php echo Html::e($checkStatusMessage); ?></p>
            <?php } ?>
            <?php if ($checkStatusItems !== []) { ?>
                <ul class="ohdear-alert__list">
                    <?php foreach ($checkStatusItems as $checkStatusItem) { ?>
                        <li><?php echo Html::e($checkStatusItem); ?></li>
                    <?php } ?>
                </ul>
            <?php } ?>
            <?php if (($checkStatusEnabled && $recheckCheckId > 0) || $checkStatusReportUrl !== '') { ?>
                <div class="ohdear-alert__actions">
                    <?php if ($checkStatusEnabled) {
                        include __DIR__.'/recheck-button.php';
                    } ?>
                    <?php if ($checkStatusReportUrl !== '') { ?>
                        <a class="ohdear-button-secondary" href="<?php echo Html::url($checkStatusReportUrl); ?>" target="_blank" rel="noopener noreferrer">View in Oh Dear</a>
                    <?php } ?>
                </div>
            <?php } ?>
        </div>
        <?php if ($checkStatusCheckedAt !== '') { ?>
            <p class="ohdear-alert__meta" title="<?php echo Html::e($checkStatus['checkedAtTitle'] ?? ''); ?>">
                <svg viewBox="0 0 16 16" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M1 8a7 7 0 1 1 14 0A7 7 0 0 1 1 8Zm7.75-4.25a.75.75 0 0 0-1.5 0V8c0 .414.336.75.75.75h3.25a.75.75 0 0 0 0-1.5h-2.5v-3.5Z" clip-rule="evenodd"/></svg>
                <?php echo Html::e($checkStatusCheckedAt); ?>
            </p>
        <?php } ?>
    </div>
    <?php
    // Reload when the check finishes a new run. The run is matched by id, since the four original pages build $checkStatus themselves.
    if ($checkStatusEnabled && $recheckCheckId > 0) {
        $pollCheckId = $recheckCheckId;
        $pollEndedAt = '';
        foreach (($data['checks'] ?? []) as $pollCheck) {
            if (is_array($pollCheck) && Html::absint($pollCheck['id'] ?? 0) === $recheckCheckId) {
                $pollEndedAt = is_string($pollCheck['endedAt'] ?? null) ? $pollCheck['endedAt'] : '';
            }
        }
        include __DIR__.'/check-poll.php';
    }
?>
</section>
