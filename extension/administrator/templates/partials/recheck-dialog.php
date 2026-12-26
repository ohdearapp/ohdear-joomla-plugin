<?php

/**
 * @copyright   (C) 2026 Oh Dear
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

use OhDear\Component\OhDear\Administrator\Html;
use OhDear\Component\OhDear\Administrator\ViewHelpers;

defined('_JEXEC') or exit;

/**
 * Recheck notification dialog.
 *
 * @var string $dialogStatus      Status code (e.g. 'ok', 'fail', 'unlink_ok', …)
 * @var bool $dialogIsOk        Whether the status represents a success
 * @var string $dialogTitle       Dialog title text
 * @var string $dialogDescription Dialog description text
 * @var array $dialogCleanParams URL params to remove after showing the dialog
 */

// A write action refused because the OAuth connection is read-only. Shared by every page that shows this dialog.
if (in_array($dialogStatus, ['readonly', 'ignore_readonly'], true)) {
    $dialogIsOk = false;
    $dialogTitle = 'Write access needed';
    $dialogDescription = 'This connection to Oh Dear has read-only access. Reconnect from the extension settings and tick write access on the Oh Dear consent screen to ignore URLs and request rechecks.';
}

// A write action refused because the account's role on the Oh Dear team, such as guest, doesn't allow changes.
if (in_array($dialogStatus, ['no_permission', 'ignore_no_permission'], true)) {
    $dialogIsOk = false;
    $dialogTitle = 'Your role can\'t change this';
    $dialogDescription = 'Your Oh Dear account can view this monitor, but its role on the team doesn\'t allow changes. Ask an owner or admin of the team for a role that can manage monitors.';
}

// Check again refused because Oh Dear allows one requested run per interval, which depends on the check.
if ($dialogStatus === 'limited') {
    $dialogWaitMinutes = Html::absint(ViewHelpers::queryKey('wait'));
    $dialogInterval = match (true) {
        $dialogWaitMinutes === 0 => '',
        $dialogWaitMinutes % 60 === 0 && $dialogWaitMinutes > 60 => ($dialogWaitMinutes / 60).' hours',
        $dialogWaitMinutes === 60 => 'hour',
        $dialogWaitMinutes === 1 => 'minute',
        default => $dialogWaitMinutes.' minutes',
    };
    $dialogIsOk = false;
    $dialogTitle = 'Run already requested';
    $dialogDescription = $dialogInterval !== ''
        ? 'Oh Dear runs this check on request at most once every '.$dialogInterval.', and a run was already requested in that time. The results show here when it finishes.'
        : 'Oh Dear already has a run of this check requested. The results show here when it finishes.';
    $dialogCleanParams[] = 'wait';
}
?>
<dialog id="ohdear-recheck-dialog" class="ohdear-dialog <?php echo $dialogIsOk ? 'is-ok' : 'is-fail'; ?>" data-clean-params="<?php echo Html::e(implode(',', $dialogCleanParams)); ?>" aria-labelledby="ohdear-recheck-title" aria-describedby="ohdear-recheck-desc">
    <div class="ohdear-dialog__content">
        <div class="ohdear-dialog__layout">
            <div class="ohdear-dialog__icon-wrapper">
                <?php if ($dialogIsOk) { ?>
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                <?php } else { ?>
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                <?php } ?>
            </div>
            <div class="ohdear-dialog__text">
                <span class="ohdear-dialog__title" id="ohdear-recheck-title"><?php echo Html::e($dialogTitle); ?></span>
                <p class="ohdear-dialog__desc" id="ohdear-recheck-desc"><?php echo Html::e($dialogDescription); ?></p>
            </div>
            <div class="ohdear-dialog__close">
                <button type="button" class="ohdear-dialog__close-btn" data-ohdear-dialog-close>
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"></path>
                    </svg>
                </button>
            </div>
        </div>
    </div>
</dialog>
