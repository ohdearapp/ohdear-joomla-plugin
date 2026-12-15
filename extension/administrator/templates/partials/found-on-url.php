<?php

use OhDear\Component\OhDear\Administrator\Html;

defined('_JEXEC') or exit;

/**
 * Combined "Found on" source + URL cell content.
 *
 * @var string $foundOnSource The page where the link/resource was found
 * @var string $foundOnUrl    The URL of the broken link or mixed content resource
 */
?>
<?php if ($foundOnSource) { ?>
    <span class="ohdear-broken-link-source">Found on <?php echo Html::e($foundOnSource); ?></span>
<?php } ?>
<?php if ($foundOnUrl) { ?>
    <span class="ohdear-broken-link-url"><?php echo Html::e($foundOnUrl); ?></span>
<?php } else { ?>
    <span class="ohdear-empty-cell">&mdash;</span>
<?php } ?>
