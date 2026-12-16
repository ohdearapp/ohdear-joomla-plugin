<?php

/**
 * @copyright   (C) 2026 Oh Dear
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

use OhDear\Component\OhDear\Administrator\Html;

defined('_JEXEC') or exit;

/**
 * Colored status code pill.
 *
 * @var int $statusCode HTTP status code (0 for unknown/timeout)
 */
$pillColor = match (true) {
    $statusCode >= 200 && $statusCode < 300 => 'green',
    $statusCode >= 300 && $statusCode < 400 => 'blue',
    $statusCode >= 400 && $statusCode < 500 => 'orange',
    $statusCode >= 500 => 'red',
    default => '',
};
$pillClass = 'ohdear-status-code-pill'.($pillColor ? ' ohdear-status-code-pill--'.$pillColor : '');
?>
<span class="<?php echo Html::e($pillClass); ?>"><?php echo Html::e((string) $statusCode); ?></span>
