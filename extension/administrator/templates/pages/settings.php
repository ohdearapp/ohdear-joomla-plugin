<?php

/**
 * @copyright   (C) 2026 Oh Dear
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

use OhDear\Component\OhDear\Administrator\Html;
use OhDear\Component\OhDear\Administrator\ViewHelpers;

defined('_JEXEC') or exit;

/** @var array $data */
$monitorId = (int) ($data['monitorId'] ?? 0);
$monitorUrl = (string) ($data['monitorUrl'] ?? '');
$monitorAppBase = (string) ($data['monitorAppBase'] ?? '');
$canWrite = (bool) ($data['canWrite'] ?? false);
$appBaseUrl = rtrim((string) ($data['appBaseUrl'] ?? 'https://ohdear.app'), '/');
?>
<div class="ohdear-page-header">
    <div class="ohdear-page-header__left">
        <h2 class="ohdear-page-title">Settings</h2>
    </div>
</div>

<?php
$updated = ViewHelpers::queryKey('updated');
?>

<?php if ($updated === 'health') { ?>
    <div class="ohdear-alert ohdear-alert--success">
        Health endpoint settings saved.
    </div>
<?php } ?>

<?php if ($updated === 'checks') { ?>
    <div class="ohdear-alert ohdear-alert--success">
        Enabled health checks saved.
    </div>
<?php } ?>

<?php if ($updated === 'debug') { ?>
    <div class="ohdear-alert ohdear-alert--success">
        Debug mode settings saved.
    </div>
<?php } ?>

<div class="ohdear-check-panels">
    <form method="post">
        <?php echo Html::token(); ?>

        <section class="ohdear-section">
            <div class="ohdear-check-section__head">
                <h3 class="ohdear-check-section__title">Connection</h3>
                <span class="ohdear-check-pill">Connected</span>
            </div>
            <p class="ohdear-check-section__lead">
                This site is connected to your Oh Dear account<?php echo $canWrite ? '' : ', with read-only access'; ?>.
            </p>

            <dl class="ohdear-details">
                <dt>Monitor</dt>
                <dd>
                    <?php if ($monitorAppBase !== '') { ?>
                        <a href="<?php echo Html::url($monitorAppBase); ?>" target="_blank" rel="noopener"><?php echo Html::e($monitorUrl !== '' ? $monitorUrl : '#'.$monitorId); ?></a>
                    <?php } else { ?>
                        <?php echo Html::e($monitorUrl !== '' ? $monitorUrl : '#'.$monitorId); ?>
                    <?php } ?>
                </dd>
                <dt>Access</dt>
                <dd><?php echo $canWrite ? 'Read and write' : 'Read only. Reconnect and tick write access to change checks from Joomla.'; ?></dd>
                <dt>OAuth client ID</dt>
                <dd><code class="ohdear-inline-raw"><?php echo Html::e((string) ($data['clientId'] ?? '')); ?></code></dd>
            </dl>

            <div class="ohdear-button-row ohdear-mt-6">
                <button type="submit"
                        name="ohdear_disconnect"
                        value="1"
                        class="ohdear-button-secondary ohdear-button-secondary--pill"
                        data-ohdear-confirm="Disconnect this site from Oh Dear?"
                        data-ohdear-confirm-text="The extension stops showing your checks until you connect again. Your health endpoint settings are kept."
                        data-ohdear-confirm-button="Disconnect">
                    Disconnect
                </button>
            </div>
            <p class="ohdear-field-hint ohdear-mt-3">
                Disconnecting removes the connection from this site only.
                To revoke it in Oh Dear as well, remove it under
                <a href="<?php echo Html::url($appBaseUrl.'/user/connected-apps'); ?>" target="_blank">Connected AI assistants</a>.
            </p>
        </section>
    </form>

    <form method="post">
        <?php echo Html::token(); ?>

        <section class="ohdear-section">
            <div class="ohdear-check-section__head">
                <h3 class="ohdear-check-section__title">Health check endpoint</h3>
            </div>
            <p class="ohdear-check-section__lead">
                Oh Dear's application health check reads this site's health from <code><?php echo Html::e(Html::healthUrl()); ?></code>. The endpoint only answers requests that send the secret you save here, so enter the same secret in Oh Dear's application health settings.
            </p>

            <?php $hasHealthCheckSecret = (bool) ($data['hasHealthCheckSecret'] ?? false); ?>
            <?php if (! $hasHealthCheckSecret) { ?>
                <div class="ohdear-alert ohdear-alert--warning">
                    <strong>The health endpoint is off.</strong> It refuses every request until you save a secret below.
                </div>
            <?php } ?>

            <div class="ohdear-field-group">
                <label for="ohdear_health_check_secret" class="ohdear-form-label">Health check secret</label>
                <input
                    name="ohdear_health_check_secret"
                    id="ohdear_health_check_secret"
                    type="password"
                    class="ohdear-input"
                    value=""
                    autocomplete="new-password"
                    spellcheck="false"
                    placeholder="<?php echo Html::e($hasHealthCheckSecret ? str_repeat('•', 8) : 'e.g. some-secret-string'); ?>"
                />
                <p class="ohdear-field-hint">
                    Oh Dear sends this secret in the <code>oh-dear-health-check-secret</code> header. Use a long, random value.
                    <?php if ($hasHealthCheckSecret) { ?>
                        A secret is saved. Leave this empty to keep it, or type a new one to replace it.
                    <?php } ?>
                </p>
                <?php if ($hasHealthCheckSecret) { ?>
                    <div class="ohdear-checkbox-row ohdear-field-group--tight">
                        <input type="checkbox" name="ohdear_clear_health_check_secret" id="ohdear_clear_health_check_secret" value="1" />
                        <label for="ohdear_clear_health_check_secret" class="ohdear-checkbox-label">Remove the saved secret (the health endpoint stops answering)</label>
                    </div>
                <?php } ?>
            </div>

            <div class="ohdear-button-row ohdear-mt-6">
                <button type="submit" name="ohdear_save_health_endpoint" value="1" class="ohdear-button-primary">
                    Save health endpoint
                </button>
            </div>
        </section>
    </form>

    <form method="post">
        <?php echo Html::token(); ?>

        <section class="ohdear-section">
            <div class="ohdear-check-section__head">
                <h3 class="ohdear-check-section__title">Enabled application health checks</h3>
            </div>
            <p class="ohdear-check-section__lead">
                Select which checks should be active on the Oh Dear health endpoint for this site.
            </p>

            <?php
            $availableChecks = [
                'Database' => 'Database Connectivity',
                'DiskSpace' => 'Free Disk Space',
                'ScheduledTasks' => 'Scheduled Tasks',
                'PHPVersion' => 'PHP Version',
                'JoomlaVersion' => 'Joomla Version',
                'ExtensionUpdates' => 'Extension Updates',
            ];
foreach ($availableChecks as $name => $label) {
    ?>
                <div class="ohdear-checkbox-row">
                    <input
                        type="checkbox"
                        name="ohdear_health_checks[]"
                        id="check_<?php echo Html::e($name); ?>"
                        value="<?php echo Html::e($name); ?>"
                        <?php echo in_array($name, $data['enabledChecks'], true) ? 'checked' : ''; ?>
                    />
                    <label for="check_<?php echo Html::e($name); ?>" class="ohdear-checkbox-label">
                        <?php echo Html::e($label); ?>
                    </label>
                </div>
            <?php } ?>

            <div class="ohdear-button-row ohdear-mt-6">
                <button type="submit" name="ohdear_save_health_checks" value="1" class="ohdear-button-primary">
                    Save health checks
                </button>
            </div>
        </section>
    </form>

    <form method="post">
        <?php echo Html::token(); ?>

        <section class="ohdear-section">
            <div class="ohdear-check-section__head">
                <h3 class="ohdear-check-section__title">Debug</h3>
            </div>
            <p class="ohdear-check-section__lead">
                When enabled, failed OAuth registration responses are written to the PHP error log.
            </p>

            <div class="ohdear-checkbox-row">
                <input
                    type="checkbox"
                    name="ohdear_debug_mode"
                    id="ohdear_debug_mode"
                    value="1"
                    <?php echo ! empty($data['debugMode']) ? 'checked' : ''; ?>
                />
                <label for="ohdear_debug_mode" class="ohdear-checkbox-label">
                    Enable debug mode
                </label>
            </div>

            <div class="ohdear-button-row ohdear-mt-6">
                <button type="submit" name="ohdear_save_debug" value="1" class="ohdear-button-primary">
                    Save debug settings
                </button>
            </div>
        </section>
    </form>
</div>
