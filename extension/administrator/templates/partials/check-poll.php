<?php

/**
 * @copyright   (C) 2026 Oh Dear
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

use OhDear\Component\OhDear\Administrator\Html;
use OhDear\Component\OhDear\Administrator\ViewHelpers;

defined('_JEXEC') or exit;

/**
 * Keeps a check page current: asks Joomla every so often whether the check has finished a new run, and
 * reloads the page when it has. Each ask is one call to Oh Dear for the monitor.
 *
 * It asks every 10 seconds for the first 10 minutes after "Check again", otherwise every 30 seconds. It skips
 * while the browser tab is hidden and stops after 30 minutes. When someone is typing or has a dialog or menu
 * open, it shows a Reload link instead of reloading under them.
 *
 * @var int $pollCheckId
 * @var string $pollEndedAt When the run the page shows ended, as Oh Dear gave it ('' when it has not run yet).
 */
$pollRecheckRequested = ViewHelpers::queryKey('recheck') === 'ok';
?>
<p class="ohdear-poll-notice" data-ohdear-poll
   data-url="<?php echo Html::url(Html::statusUrl()); ?>"
   data-check-id="<?php echo Html::e((string) $pollCheckId); ?>"
   data-ended-at="<?php echo Html::e($pollEndedAt); ?>"
   data-fast="<?php echo $pollRecheckRequested ? '1' : '0'; ?>"
   hidden>
    New results are in. <a href="" data-ohdear-poll-reload>Reload the page</a>
</p>
