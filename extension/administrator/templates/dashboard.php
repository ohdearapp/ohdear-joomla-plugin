<?php

/**
 * @copyright   (C) 2026 Oh Dear
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

use OhDear\Component\OhDear\Administrator\Html;

defined('_JEXEC') or exit;

/** @var array $data */
$header = $data['header'] ?? [];
$headerLabel = (string) ($header['label'] ?? '');
$headerUrl = (string) ($header['url'] ?? '');
$headerAppUrl = (string) ($header['appUrl'] ?? '');
$headerStatusClass = (string) ($header['statusClass'] ?? 'ohdear-status--pending');
?>
<div class="ohdear-admin-page">
    <div class="ohdear-topbar">
        <img class="ohdear-topbar__logo" src="<?php echo Html::url(Html::media('img/logo.svg')); ?>" alt="Oh Dear" width="56" height="34">
    </div>

    <div class="ohdear-container">
        <header class="ohdear-header">
            <div class="ohdear-header__side">
                <?php if ($headerAppUrl !== '') { ?>
                    <a class="ohdear-header__back" href="<?php echo Html::url($headerAppUrl); ?>" target="_blank" rel="noopener noreferrer">
                        Open in Oh Dear
                        <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5.22 14.78a.75.75 0 0 0 1.06 0l7.22-7.22v5.69a.75.75 0 0 0 1.5 0v-7.5a.75.75 0 0 0-.75-.75h-7.5a.75.75 0 0 0 0 1.5h5.69l-7.22 7.22a.75.75 0 0 0 0 1.06Z" clip-rule="evenodd"/></svg>
                    </a>
                <?php } ?>
            </div>
            <?php if ($headerLabel !== '') { ?>
                <h1 class="ohdear-header__title">
                    <span class="ohdear-status-dot <?php echo Html::e($headerStatusClass); ?>" aria-hidden="true"></span>
                    <?php if ($headerUrl !== '') { ?>
                        <a href="<?php echo Html::url($headerUrl); ?>" target="_blank" rel="noopener noreferrer"><?php echo Html::e($headerLabel); ?></a>
                    <?php } else { ?>
                        <span><?php echo Html::e($headerLabel); ?></span>
                    <?php } ?>
                </h1>
            <?php } ?>
            <div class="ohdear-header__side" aria-hidden="true"></div>
        </header>

        <div class="ohdear-layout layout">
            <?php $data['dashboard']->renderTabs($data['tab']); ?>

            <div class="ohdear-content content">
                <?php
                if (! empty($data['apiError'])) {
                    $errorType = $data['apiError']['type'] ?? 'unknown';
                    $errorStatus = (int) ($data['apiError']['status'] ?? 0);
                    $settingsUrl = Html::url(Html::adminUrl(['tab' => 'settings']));

                    if ($errorType === 'request_failed') {
                        $bannerMessage = 'Could not reach the Oh Dear API. Please check your connection and try again.';
                        $bannerClass = 'ohdear-alert--warning';
                    } elseif ($errorStatus === 401 || $errorStatus === 403) {
                        $bannerMessage = 'The connection to Oh Dear is no longer valid or doesn\'t have access to this monitor. <a href="'.$settingsUrl.'">Disconnect and connect again in Settings</a>.';
                        $bannerClass = 'ohdear-alert--error';
                    } elseif ($errorStatus === 404) {
                        $bannerMessage = 'This monitor was not found in Oh Dear. It may have been deleted. <a href="'.$settingsUrl.'">Disconnect and connect again in Settings</a>.';
                        $bannerClass = 'ohdear-alert--error';
                    } elseif ($errorStatus === 429) {
                        $bannerMessage = 'Oh Dear is rate limiting requests. Please wait a moment and refresh the page.';
                        $bannerClass = 'ohdear-alert--warning';
                    } elseif ($errorStatus >= 500) {
                        $bannerMessage = 'Oh Dear is temporarily unavailable. Your data will appear when the service is back.';
                        $bannerClass = 'ohdear-alert--warning';
                    } else {
                        $bannerMessage = 'Something went wrong while loading your monitor data. Please try refreshing the page.';
                        $bannerClass = 'ohdear-alert--warning';
                    }
                    ?>

                    <div class="ohdear-section">
                        <div class="ohdear-alert <?php echo Html::e($bannerClass); ?>">
                            <?php echo $bannerMessage; ?>
                        </div>
                    </div>
                <?php } ?>
                <?php $data['dashboard']->renderTabContent($data['tab']); ?>
            </div>
        </div>
    </div>
</div>
<?php include __DIR__.'/partials/confirm-dialog.php'; ?>
