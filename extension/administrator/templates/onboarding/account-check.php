<?php

/**
 * @copyright   (C) 2026 Oh Dear
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

use OhDear\Component\OhDear\Administrator\Html;
use OhDear\Component\OhDear\Administrator\ViewHelpers;

defined('_JEXEC') or exit;
?>
<div class="ohdear-admin-page ohdear-admin-page--centered">
    <div class="ohdear-onboarding">
        <div class="ohdear-onboarding__logo">
            <img src="<?php echo Html::url(Html::media('img/logo.svg')); ?>" alt="Oh Dear" height="48">
        </div>

        <?php if (ViewHelpers::queryKey('disconnected') === '1') { ?>
            <div class="ohdear-alert ohdear-alert--success">
                This site is disconnected from Oh Dear. Your health endpoint settings were kept.
            </div>
        <?php } ?>

        <h1>Welcome to Oh Dear</h1>
        <p>Do you already have an Oh Dear account?</p>

        <div class="ohdear-onboarding-options">
            <a class="ohdear-button-primary"
               href="<?php echo Html::url(Html::adminUrl(['step' => 'connect'])); ?>">
                Yes, I have an account
            </a>

            <a class="ohdear-button-secondary ohdear-button-secondary--pill"
               href="https://ohdear.app/register" target="_blank">
                No, I don't have an account yet
            </a>
        </div>

        <p class="ohdear-onboarding__footnote">
            Oh Dear is a monitoring service that checks your website for uptime, broken links, mixed content and more.
        </p>
    </div>
</div>
