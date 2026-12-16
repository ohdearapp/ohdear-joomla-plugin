<?php

/**
 * @copyright   (C) 2026 Oh Dear
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

use OhDear\Component\OhDear\Administrator\Html;

defined('_JEXEC') or exit;

use OhDear\Component\OhDear\Administrator\OverviewRows;

/** @var array $data */
$tabs = $data['tabs'];
$availableChecks = $data['availableChecks'] ?? [];
$hasMonitor = (bool) $data['monitorId'];

// Sidebar items are plain text, like the Oh Dear app: only the current page gets a chip.
// Each enabled check gets an item, in the app's order.
$checkItems = [];
foreach (OverviewRows::CHECKS as $checkType => $checkConfig) {
    if ($hasMonitor && in_array($checkType, $availableChecks, true)) {
        $checkItems[$checkConfig['tab']] = $checkConfig['title'];
    }
}

$renderItem = static function (string $tab, string $label) use ($tabs): void {
    $isActive = str_contains($tabs[$tab]['class'], 'is-active');
    ?>
    <li<?php echo $isActive ? ' class="active"' : ''; ?>>
        <a href="<?php echo Html::url($tabs[$tab]['url']); ?>" class="<?php echo Html::e($tabs[$tab]['class']); ?>"<?php echo $isActive ? ' aria-current="page"' : ''; ?>><?php echo Html::e($label); ?></a>
    </li>
    <?php
};
?>
<nav class="sidebar" aria-label="Monitor navigation">
    <ul class="menu">
        <?php $renderItem('overview', 'Overview'); ?>
    </ul>

    <?php if ($checkItems !== []) { ?>
        <div class="sidebar-group">
            <h2 class="sidebar-heading">Checks</h2>
            <ul class="menu">
                <?php foreach ($checkItems as $tab => $label) {
                    $renderItem($tab, $label);
                } ?>
            </ul>
        </div>
    <?php } ?>

    <div class="sidebar-group">
        <h2 class="sidebar-heading">Extension</h2>
        <ul class="menu">
            <?php $renderItem('settings', 'Settings'); ?>
        </ul>
    </div>
</nav>
