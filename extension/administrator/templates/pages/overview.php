<?php

/**
 * @copyright   (C) 2026 Oh Dear
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

use OhDear\Component\OhDear\Administrator\Html;
use OhDear\Component\OhDear\Administrator\ViewHelpers;

defined('_JEXEC') or exit;

/**
 * Overview: one row per check, like the checks overview in the Oh Dear app.
 * Active checks give a verdict and when they last ran; checks that are off can be enabled from here.
 *
 * @var array $data
 */
$rows = $data['rows'] ?? [];
$disabledRows = $data['disabledRows'] ?? [];
$canWrite = (bool) ($data['canWrite'] ?? true);
$tabUrl = static fn(string $tab): string => Html::adminUrl(['tab' => $tab]);
$statusClasses = [
    'ok' => 'ohdear-status--ok',
    'warn' => 'ohdear-status--warn',
    'err' => 'ohdear-status--err',
    'errored' => 'ohdear-status--errored',
    'pending' => 'ohdear-status--pending',
];
$readOnlyTitle = 'This connection has read-only access. Reconnect to Oh Dear with write access to change checks.';

$toggleNotices = [
    'enabled' => [
        'ok' => ['success', 'The check is enabled. Its first results will show here once it has run.'],
        'readonly' => ['warning', 'This connection has read-only access, so the check could not be enabled. Reconnect to Oh Dear with write access, or enable it in Oh Dear.'],
        'no_permission' => ['warning', 'Your role on this Oh Dear team can\'t change checks, so the check could not be enabled. Ask an owner or admin of the team for a role that can manage monitors.'],
        'fail' => ['error', 'We could not enable the check right now. Please try again in a moment, or enable it in Oh Dear.'],
    ],
    'disabled' => [
        'ok' => ['success', 'The check is disabled. It no longer runs or sends alerts, and its history is kept in Oh Dear.'],
        'readonly' => ['warning', 'This connection has read-only access, so the check could not be disabled. Reconnect to Oh Dear with write access, or disable it in Oh Dear.'],
        'no_permission' => ['warning', 'Your role on this Oh Dear team can\'t change checks, so the check could not be disabled. Ask an owner or admin of the team for a role that can manage monitors.'],
        'fail' => ['error', 'We could not disable the check right now. Please try again in a moment, or disable it in Oh Dear.'],
    ],
];
$toggleNotice = null;
foreach ($toggleNotices as $param => $messages) {
    $value = ViewHelpers::queryKey($param);
    if (isset($messages[$value])) {
        $toggleNotice = $messages[$value];
    }
}

$dialogStatus = ViewHelpers::queryKey('recheck');
if ($dialogStatus) {
    $dialogIsOk = $dialogStatus === 'ok';
    $dialogTitle = $dialogIsOk ? 'Success' : 'Request failed';
    $dialogDescription = $dialogIsOk ? 'The check will run again soon.' : 'We couldn\'t request a new run right now. Please try again in a moment.';
    $dialogCleanParams = ['recheck'];
    include __DIR__.'/../partials/recheck-dialog.php';
}
?>
<div class="ohdear-overview">
    <?php if ($toggleNotice !== null) { ?>
        <div class="ohdear-alert ohdear-alert--<?php echo Html::e($toggleNotice[0]); ?>">
            <?php echo Html::e($toggleNotice[1]); ?>
        </div>
    <?php } ?>

    <section aria-labelledby="ohdear-active-checks-heading">
        <div class="ohdear-overview__head">
            <h2 id="ohdear-active-checks-heading" class="ohdear-overview__heading">
                Active <span class="ohdear-count"><?php echo Html::e((string) count($rows)); ?></span>
            </h2>
            <?php if ($disabledRows !== []) { ?>
                <a href="#ohdear-disabled-checks" class="ohdear-overview__more">
                    <?php echo Html::e(count($disabledRows).' more '.(count($disabledRows) === 1 ? 'check' : 'checks').' you can enable'); ?>
                    <span aria-hidden="true">&darr;</span>
                </a>
            <?php } ?>
        </div>

        <?php if ($rows === []) { ?>
            <p class="ohdear-muted-text">No checks enabled yet. Enable a check below to start monitoring.</p>
        <?php } else { ?>
            <div class="ohdear-overview-list">
                <?php foreach ($rows as $row) {
                    $isIssue = in_array($row['status'], ['warn', 'err'], true);
                    ?>
                    <div class="ohdear-overview-row">
                        <div class="ohdear-overview-row__name">
                            <span class="ohdear-status-dot <?php echo Html::e($statusClasses[$row['status']] ?? 'ohdear-status--pending'); ?>" aria-hidden="true"></span>
                            <a class="ohdear-overview-row__link" href="<?php echo Html::url($tabUrl($row['tab'])); ?>"><?php echo Html::e($row['title']); ?></a>
                        </div>

                        <?php if ($row['headline'] !== null) { ?>
                            <div class="ohdear-overview-row__headline">
                                <?php if ($isIssue) { ?>
                                    <span class="ohdear-pill ohdear-pill--<?php echo $row['status'] === 'err' ? 'red' : 'orange'; ?>"><?php echo Html::e($row['headline']); ?></span>
                                <?php } else { ?>
                                    <svg class="ohdear-overview-row__check" viewBox="0 0 12 10" aria-hidden="true"><path d="M1 5.5 4.2 8.5 11 1.5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                    <span><?php echo Html::e($row['headline']); ?></span>
                                <?php } ?>
                            </div>
                            <?php if ($row['details'] !== null && $row['details'] !== '') { ?>
                                <p class="ohdear-overview-row__details<?php echo $isIssue ? ' is-issue' : ''; ?>" title="<?php echo Html::e($row['details']); ?>"><?php echo Html::e($row['details']); ?></p>
                            <?php } ?>
                        <?php } else { ?>
                            <p class="ohdear-overview-row__message"><?php echo Html::e((string) $row['message']); ?></p>
                        <?php } ?>

                        <div class="ohdear-overview-row__checked">
                            <?php if ($row['checkedAgo'] !== '') { ?>
                                <time datetime="<?php echo Html::e($row['checkedAt']); ?>" title="Last checked <?php echo Html::e($row['checkedAt']); ?> UTC"><?php echo Html::e($row['checkedAgo']); ?></time>
                            <?php } else { ?>
                                Not checked yet
                            <?php } ?>
                        </div>

                        <details class="ohdear-overview-menu">
                            <summary class="ohdear-overview-menu__toggle" aria-label="<?php echo Html::e('Actions for '.$row['title']); ?>">
                                <svg viewBox="0 0 20 4" aria-hidden="true"><circle cx="2" cy="2" r="2"/><circle cx="10" cy="2" r="2"/><circle cx="18" cy="2" r="2"/></svg>
                            </summary>
                            <div class="ohdear-overview-menu__items">
                                <a href="<?php echo Html::url($tabUrl($row['tab'])); ?>">View report</a>
                                <?php if ($row['reportUrl'] !== '') { ?>
                                    <a href="<?php echo Html::url($row['reportUrl']); ?>" target="_blank" rel="noopener">View in Oh Dear <span aria-hidden="true">&#8599;</span></a>
                                <?php } ?>
                                <?php if ($row['checkId'] > 0) { ?>
                                    <form method="post">
                                        <?php echo Html::token(); ?>
                                        <input type="hidden" name="ohdear_request_run" value="1" />
                                        <input type="hidden" name="check_id" value="<?php echo Html::e((string) $row['checkId']); ?>" />
                                        <input type="hidden" name="tab" value="overview" />
                                        <button type="submit"<?php echo $canWrite ? '' : ' disabled title="'.Html::e($readOnlyTitle).'"'; ?>>Check again</button>
                                    </form>
                                <?php } ?>
                                <a href="<?php echo Html::url($row['docsUrl']); ?>" target="_blank" rel="noopener">View docs <span aria-hidden="true">&#8599;</span></a>
                                <?php if ($row['checkId'] > 0) { ?>
                                    <form method="post" class="ohdear-overview-menu__separated">
                                        <?php echo Html::token(); ?>
                                        <input type="hidden" name="ohdear_disable_check" value="1" />
                                        <input type="hidden" name="check_id" value="<?php echo Html::e((string) $row['checkId']); ?>" />
                                        <input type="hidden" name="check_type" value="<?php echo Html::e($row['type']); ?>" />
                                        <button type="submit"
                                            <?php if ($canWrite) { ?>
                                                data-ohdear-confirm="<?php echo Html::e('Disable the '.$row['title'].' check?'); ?>"
                                                data-ohdear-confirm-text="It stops running and sending alerts. Its history is kept in Oh Dear, and you can enable it again from this page."
                                                data-ohdear-confirm-button="Disable check"
                                            <?php } else { ?>
                                                disabled title="<?php echo Html::e($readOnlyTitle); ?>"
                                            <?php } ?>>Disable check</button>
                                    </form>
                                <?php } ?>
                            </div>
                        </details>
                    </div>
                <?php } ?>
            </div>
        <?php } ?>
    </section>

    <?php if ($disabledRows !== []) { ?>
        <section id="ohdear-disabled-checks" class="ohdear-overview__disabled" tabindex="-1" aria-labelledby="ohdear-disabled-checks-heading">
            <h2 id="ohdear-disabled-checks-heading" class="ohdear-overview__heading ohdear-overview__heading--muted">
                Not enabled <span class="ohdear-count"><?php echo Html::e((string) count($disabledRows)); ?></span>
            </h2>
            <div class="ohdear-overview-list">
                <?php foreach ($disabledRows as $row) { ?>
                    <div class="ohdear-overview-row ohdear-overview-row--disabled">
                        <div class="ohdear-overview-row__name">
                            <span class="ohdear-status-dot ohdear-status--off" aria-hidden="true"></span>
                            <span><?php echo Html::e($row['title']); ?></span>
                        </div>
                        <div class="ohdear-overview-row__description">
                            <p><?php echo Html::e($row['description']); ?></p>
                            <a href="<?php echo Html::url($row['docsUrl']); ?>" target="_blank" rel="noopener">View docs</a>
                        </div>
                        <?php if ($row['checkId'] > 0) { ?>
                            <form method="post" class="ohdear-overview-row__enable">
                                <?php echo Html::token(); ?>
                                <input type="hidden" name="ohdear_enable_check" value="1" />
                                <input type="hidden" name="check_id" value="<?php echo Html::e((string) $row['checkId']); ?>" />
                                <input type="hidden" name="check_type" value="<?php echo Html::e($row['type']); ?>" />
                                <button type="submit" class="ohdear-button-secondary ohdear-button-secondary--pill"<?php echo $canWrite ? '' : ' disabled title="'.Html::e($readOnlyTitle).'"'; ?>>Enable</button>
                            </form>
                        <?php } ?>
                    </div>
                <?php } ?>
            </div>
        </section>
    <?php } ?>
</div>
