<?php

/**
 * @copyright   (C) 2026 Oh Dear
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

use OhDear\Component\OhDear\Administrator\Html;
use OhDear\Component\OhDear\Administrator\ViewHelpers;

defined('_JEXEC') or exit;

/** @var array $data */
?>

<div class="ohdear-admin-page ohdear-admin-page--centered">
    <div class="ohdear-onboarding">
        <div class="ohdear-onboarding__logo">
            <img src="<?php echo Html::url(Html::media('img/logo.svg')); ?>" alt="Oh Dear"
                 height="48">
        </div>

        <?php
        $oauthError = $data['oauthError'] ?? (ViewHelpers::queryKey('oauth_error'));
$oauthMessages = [
    'state' => 'The authorization session expired. Please try again.',
    'code' => 'No authorization code was received from Oh Dear. Please try again.',
    'request' => 'Could not reach Oh Dear to complete the authorization. Please try again.',
    'token' => 'Oh Dear did not return a valid token. Please try again.',
    'monitor' => 'We could not find a monitor for this site in the Oh Dear team you picked. Add this site as a monitor in Oh Dear, then connect again.',
    'client' => 'Could not register this site with Oh Dear. Please try again.',
    'validation' => 'The credentials from Oh Dear could not be verified. Please try again.',
];
if (isset($oauthMessages[$oauthError])) { ?>
            <div class="ohdear-alert ohdear-alert--error">
                <?php echo Html::e($oauthMessages[$oauthError]); ?>
            </div>
        <?php } ?>

        <p>
            We will take you to Oh Dear and back to get your credentials.
        </p>
        <p>
            On the Oh Dear screen, pick the team that monitors this site. Tick write access too if you want to ignore broken links and request rechecks from Joomla.
        </p>

        <a href="<?php echo Html::url($data['authorizeUrl']); ?>"
           class="ohdear-button-primary">
            Continue with Oh Dear
        </a>
    </div>
</div>
