<?php

/**
 * @copyright   (C) 2026 Oh Dear
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

use OhDear\Component\OhDear\Administrator\Html;

defined('_JEXEC') or exit;

/**
 * Recheck button form partial.
 *
 * @var int $recheckCheckId  The Oh Dear check ID (must be > 0 to render).
 * @var string $recheckTab      The tab slug used for the redirect after submission.
 * @var array $data            Page data; `canWrite` false disables the button (read-only connection).
 */
$recheckReadOnly = isset($data['canWrite']) && ! $data['canWrite'];

if ($recheckCheckId > 0) { ?>
    <form method="post" class="ohdear-recheck-form">
        <?php echo Html::token(); ?>
        <input type="hidden" name="ohdear_request_run" value="1" />
        <input type="hidden" name="check_id" value="<?php echo Html::e((string) $recheckCheckId); ?>" />
        <input type="hidden" name="tab" value="<?php echo Html::e($recheckTab); ?>" />
        <button type="submit"
                class="ohdear-button-secondary"
                <?php if ($recheckReadOnly) { ?>
                    disabled
                    title="This connection has read-only access. Reconnect to Oh Dear with write access to request rechecks."
                <?php } else { ?>
                    title="Request a new run for this check"
                <?php } ?>>
            Check again
        </button>
    </form>
<?php } ?>
