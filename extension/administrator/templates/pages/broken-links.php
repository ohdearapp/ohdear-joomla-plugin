<?php

/**
 * @copyright   (C) 2026 Oh Dear
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

use OhDear\Component\OhDear\Administrator\Html;

defined('_JEXEC') or exit;

use OhDear\Component\OhDear\Administrator\BrokenLinkLocator;
use OhDear\Component\OhDear\Administrator\ViewHelpers;

/** @var array $data */
$hasBrokenLinksCheck = in_array('broken_links', $data['availableChecks'] ?? [], true);
$broken = $data['checks']['broken_links'] ?? [];
$result = isset($broken['result']) ? strtolower((string) $broken['result']) : '';
$statusClass = $data['statusClass'];
$message = $data['statusMessage'];
$brokenLinksCount = count($data['brokenLinks'] ?? []);
$sectionTitle = 'Broken links';
$sectionLead = $brokenLinksCount > 0 ? 'These URLs returned an error or timed out on the latest crawl.' : '';
?>

<?php
$checkStatus = [
    'title' => 'Broken links',
    'statusClass' => $statusClass,
    'message' => (string) $message,
    'enabled' => $hasBrokenLinksCheck,
    'checkedAtLabel' => ViewHelpers::checkedAgoLabel($data['brokenLinksRaw']['meta']['run_ended_at'] ?? null),
    'checkedAtTitle' => (string) ($data['brokenLinksRaw']['meta']['run_ended_at'] ?? ''),
    'reportUrl' => ($data['monitorAppBase'] ?? '') !== '' ? $data['monitorAppBase'].'/check/broken-links/report' : '',
    'recheckCheckId' => isset($data['checks']['broken_links']['id']) ? Html::absint($data['checks']['broken_links']['id']) : 0,
    'recheckTab' => 'broken-links',
];
include __DIR__.'/../partials/check-status.php';
?>

<div class="ohdear-check-panels">
    <section class="ohdear-section">
        <header class="ohdear-app-health__header">
            <div class="ohdear-app-health__header-text">
                <h3 class="ohdear-check-section__title"><?php echo Html::e($sectionTitle); ?></h3>
                <?php if ($sectionLead !== '') { ?>
                    <p class="ohdear-check-section__lead"><?php echo Html::e($sectionLead); ?></p>
                <?php } ?>
            </div>
            <?php if ($brokenLinksCount > 0) { ?>
                <span class="ohdear-check-pill ohdear-check-pill--application-health"><?php echo Html::e($brokenLinksCount.' found'); ?></span>
            <?php } ?>
        </header>

        <?php
    $statusCodePillPartial = __DIR__.'/../partials/status-code-pill.php';
$foundOnUrlPartial = __DIR__.'/../partials/found-on-url.php';
?>
        <?php if (! empty($data['brokenLinks'])) { ?>
            <table class="ohdear-table">
                <thead>
                <tr>
                    <th>Status code</th>
                    <th>URL</th>
                    <th>Link text</th>
                    <th></th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($data['brokenLinks'] as $row) { ?>
                    <?php
            $url = (string) ($row['crawled_url'] ?? $row['url'] ?? '');
                    $statusCode = (int) ($row['status_code'] ?? $row['status'] ?? 0);
                    $text = (string) ($row['link_text'] ?? $row['text'] ?? $row['anchor_text'] ?? '');
                    $source = (string) ($row['found_on_url'] ?? $row['source_url'] ?? $row['found_on'] ?? '');

                    // Where the link can be fixed: the article or Custom module that holds it.
                    $target = is_array($row['edit_target'] ?? null) ? $row['edit_target'] : null;
                    $targetId = $target !== null ? (int) $target['id'] : 0;
                    $targetType = $target !== null ? (string) $target['type'] : '';
                    $targetLabel = $target !== null ? (string) $target['label'] : '';
                    $targetShared = $target !== null && ! empty($target['shared']);
                    $canEdit = $target !== null && ! empty($target['canEdit']);
                    $lockReason = $targetType === BrokenLinkLocator::TYPE_MODULE ? ViewHelpers::EDIT_MODULE_DENIED : ViewHelpers::EDIT_ARTICLE_DENIED;
                    $editPrompt = $targetShared
                        ? 'New URL for this link in '.$targetLabel.'. This changes every page that uses it.'
                        : 'New URL for this link:';
                    ?>
                    <tr>
                        <td><?php include $statusCodePillPartial; ?></td>
                        <td><?php
                            $foundOnSource = $source;
                    $foundOnUrl = $url;
                    include $foundOnUrlPartial;
                    ?></td>
                        <td class="ohdear-cell-truncate">
                            <?php echo $text !== '' ? Html::e($text) : '&mdash;'; ?>
                            <?php if (! empty($target['elsewhere'])) { ?>
                                <span class="ohdear-broken-link-location">In <?php echo Html::e($targetLabel); ?></span>
                            <?php } ?>
                        </td>
                        <td class="ohdear-text-right">
                            <?php
                            $canIgnore = ! isset($data['canWrite']) || $data['canWrite'];
                    $readOnlyIgnoreTitle = 'This connection has read-only access. Reconnect to Oh Dear with write access to ignore URLs.';
                    ?>
                            <?php if ($targetId > 0) { ?>
                                <?php
                        // A button keeps its place and loses only its link; a text link becomes plain text.
                        $isButton = ! empty($target['isButton']);
                                $unlinkTitle = $isButton ? 'Remove the link but keep the button' : 'Remove the link but keep its text';
                                $unlinkEffect = $isButton ? 'the button stays without a link' : 'the link is removed';
                                ?>
                                <details class="ohdear-overview-menu ohdear-row-menu">
                                    <summary class="ohdear-overview-menu__toggle" aria-label="<?php echo Html::e('Actions for '.$url); ?>">
                                        <svg viewBox="0 0 20 4" aria-hidden="true"><circle cx="2" cy="2" r="2"/><circle cx="10" cy="2" r="2"/><circle cx="18" cy="2" r="2"/></svg>
                                    </summary>
                                    <div class="ohdear-overview-menu__items">
                                        <?php if (! $canEdit) { ?>
                                            <?php echo ViewHelpers::lockedButton('Edit URL', $lockReason); ?>
                                        <?php } ?>
                                        <?php if ($canEdit) { ?>
                                            <form method="post"
                                                data-ohdear-edit-prompt="<?php echo Html::e($editPrompt); ?>"
                                                data-ohdear-edit-url="<?php echo Html::e($url); ?>">
                                                <?php echo Html::token(); ?>
                                                <input type="hidden" name="ohdear_edit_link" value="1" />
                                                <input type="hidden" name="target_type" value="<?php echo Html::e($targetType); ?>" />
                                                <input type="hidden" name="target_id" value="<?php echo Html::e((string) $targetId); ?>" />
                                                <input type="hidden" name="crawled_url" value="<?php echo Html::e($url); ?>" />
                                                <input type="hidden" name="link_text" value="<?php echo Html::e($text); ?>" />
                                                <input type="hidden" name="replacement_url" value="" />
                                                <button type="submit" title="Change the link href">Edit URL</button>
                                            </form>
                                        <?php } ?>
                                        <form method="post">
                                            <?php echo Html::token(); ?>
                                            <input type="hidden" name="ohdear_ignore_url" value="1" />
                                            <input type="hidden" name="ignore_url" value="<?php echo Html::e($url); ?>" />
                                            <?php if ($canIgnore) { ?>
                                                <button type="submit" title="Ignore this URL in future crawls">Ignore in Oh Dear</button>
                                            <?php } else { ?>
                                                <button type="submit" disabled title="<?php echo Html::e($readOnlyIgnoreTitle); ?>">Ignore in Oh Dear</button>
                                            <?php } ?>
                                        </form>
                                        <?php if (! $canEdit) { ?>
                                            <div class="ohdear-overview-menu__separated">
                                                <?php echo ViewHelpers::lockedButton('Unlink', $lockReason); ?>
                                            </div>
                                        <?php } ?>
                                        <?php if ($canEdit) { ?>
                                            <form method="post" class="ohdear-overview-menu__separated">
                                                <?php echo Html::token(); ?>
                                                <input type="hidden" name="ohdear_unlink_link" value="1" />
                                                <input type="hidden" name="target_type" value="<?php echo Html::e($targetType); ?>" />
                                                <input type="hidden" name="target_id" value="<?php echo Html::e((string) $targetId); ?>" />
                                                <input type="hidden" name="crawled_url" value="<?php echo Html::e($url); ?>" />
                                                <input type="hidden" name="link_text" value="<?php echo Html::e($text); ?>" />
                                                <button type="submit"
                                                    title="<?php echo Html::e($unlinkTitle); ?>"
                                                    <?php if ($targetShared) { ?>
                                                        data-ohdear-confirm="<?php echo Html::e('Unlink in '.$targetLabel.'?'); ?>"
                                                        data-ohdear-confirm-text="<?php echo Html::e('This link is in '.$targetLabel.', so '.$unlinkEffect.' on every page that uses it. Modules have no versions, so note the old URL if you may want it back.'); ?>"
                                                        data-ohdear-confirm-button="Unlink"
                                                    <?php } ?>>Unlink</button>
                                            </form>
                                        <?php } ?>
                                    </div>
                                </details>
                            <?php } else { ?>
                                <form class="ohdear-inline-form" method="post">
                                    <?php echo Html::token(); ?>
                                    <input type="hidden" name="ohdear_ignore_url" value="1" />
                                    <input type="hidden" name="ignore_url" value="<?php echo Html::e($url); ?>" />
                                    <?php if ($canIgnore) { ?>
                                        <button type="submit" class="ohdear-broken-link-action ohdear-broken-link-action--ignore" title="Ignore this URL in future crawls">Ignore</button>
                                    <?php } else { ?>
                                        <button type="submit" class="ohdear-broken-link-action ohdear-broken-link-action--ignore" disabled title="<?php echo Html::e($readOnlyIgnoreTitle); ?>">Ignore</button>
                                    <?php } ?>
                                </form>
                            <?php } ?>
                        </td>
                    </tr>
                <?php } ?>
                </tbody>
            </table>
        <?php } elseif (! empty($data['fetchError'])) { ?>
            <div class="ohdear-alert ohdear-alert--warning">
                Could not load broken links data from Oh Dear. Please try again later.
            </div>
        <?php } elseif (in_array($result, ['succeeded', 'ok', 'passed'], true)) { ?>
            <p class="ohdear-check-section__lead">No broken links were found in the latest crawl.</p>
        <?php } else { ?>
            <p class="ohdear-check-section__lead">No broken links data available yet.</p>
        <?php } ?>
    </section>
</div>

<?php
$recheckStatus = ViewHelpers::queryKey('recheck');
$actStatus = ViewHelpers::queryKey('act');
$dialogStatus = $recheckStatus ?: $actStatus;

if ($dialogStatus) {
    $dialogIsOk = str_contains($dialogStatus, '_ok') || $dialogStatus === 'ok';
    $dialogTitle = 'Action completed';
    $dialogDescription = 'The requested action has been processed.';

    if ($dialogStatus === 'ok') {
        $dialogTitle = 'Success';
        $dialogDescription = 'The Broken Links check will run again soon.';
    } elseif ($dialogStatus === 'fail') {
        $dialogTitle = 'Request failed';
        $dialogDescription = 'We couldn\'t request a new run right now. Please try again in a moment.';
    } elseif ($dialogStatus === 'unlink_ok') {
        $dialogTitle = 'Link unlinked';
        $dialogDescription = 'The link was removed. Its text or button stays in place.';
    } elseif ($dialogStatus === 'unlink_fail') {
        $dialogTitle = 'Unlink failed';
        $dialogDescription = 'We couldn\'t find the link where it was reported, or couldn\'t save the change.';
    } elseif ($dialogStatus === 'edit_ok') {
        $dialogTitle = 'Link updated';
        $dialogDescription = 'The link now points to the new URL.';
    } elseif ($dialogStatus === 'edit_fail') {
        $dialogTitle = 'Update failed';
        $dialogDescription = 'We couldn\'t find the link where it was reported, or couldn\'t save the change.';
    } elseif ($dialogStatus === 'ignore_ok') {
        $dialogTitle = 'URL ignored';
        $dialogDescription = 'The URL has been added to your ignore list in Oh Dear.';
    } elseif ($dialogStatus === 'ignore_fail') {
        $dialogTitle = 'Ignore failed';
        $dialogDescription = 'Failed to add the URL to your ignore list. Please check your settings.';
    } elseif ($dialogStatus === 'ignore_conf') {
        $dialogTitle = 'Configuration missing';
        $dialogDescription = 'Cannot ignore this URL because the API key or Monitor ID is not configured. Please check your settings.';
    }

    $dialogCleanParams = ['recheck', 'act'];
    include __DIR__.'/../partials/recheck-dialog.php';
} ?>

