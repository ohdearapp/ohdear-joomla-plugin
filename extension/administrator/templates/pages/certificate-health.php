<?php

/**
 * @copyright   (C) 2026 Oh Dear
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

use OhDear\Component\OhDear\Administrator\Html;

defined('_JEXEC') or exit;

/**
 * Certificate health, laid out like Oh Dear's report: the checks (failed ones with the reason), the main
 * certificate's details and what changed, and the chain the server sent.
 *
 * @var array $data
 */
use OhDear\Component\OhDear\Administrator\OverviewRows;

include __DIR__.'/../partials/check-page-head.php';

$report = is_array($data['report'] ?? null) ? $data['report'] : [];
$details = is_array($report['certificate_details'] ?? null) ? $report['certificate_details'] : [];
$certificateChecks = array_values(array_filter(is_array($report['certificate_checks'] ?? null) ? $report['certificate_checks'] : [], 'is_array'));
$failedChecks = array_values(array_filter($certificateChecks, static fn(array $check) => empty($check['passed'])));
$passedChecks = array_values(array_filter($certificateChecks, static fn(array $check) => ! empty($check['passed'])));
$chain = is_array($report['certificate_chain'] ?? null) ? $report['certificate_chain'] : null;
$chainCertificates = array_values(array_filter(is_array($chain['certificates'] ?? null) ? $chain['certificates'] : [], 'is_array'));
$chainVerified = ! empty($chain['verified']);
$changes = array_values(array_filter(is_array($report['certificate_changes'] ?? null) ? $report['certificate_changes'] : [], 'is_array'));
$latestRunErrored = ! empty($report['latest_run_errored']);
$hasCertificate = $details !== [];
$coveredDomains = array_values(array_filter(is_array($details['covered_domains'] ?? null) ? $details['covered_domains'] : [], 'is_string'));
$monitorHost = (string) (parse_url((string) ($data['monitorUrl'] ?? ''), PHP_URL_HOST) ?: '');

$date = static function (mixed $value, string $format = 'M j, Y'): string {
    $timestamp = OverviewRows::timestamp($value);

    return $timestamp !== null ? gmdate($format, $timestamp) : '—';
};
$checkIcon = static function (bool $passed): void {
    echo '<span class="ohdear-status-dot '.($passed ? 'ohdear-status--ok' : 'ohdear-status--err').'" aria-hidden="true"></span>';
};
?>
<div class="ohdear-check-panels">
    <?php if ($latestRunErrored) { ?>
        <p class="ohdear-check-section__lead">
            The latest check couldn't complete.<?php echo $certificateChecks !== [] ? ' The results below are from the last completed check.' : ''; ?>
        </p>
    <?php } ?>

    <section class="ohdear-section">
        <h3 class="ohdear-check-section__title"><?php echo $latestRunErrored ? 'Latest available certificate checks' : 'Certificate checks'; ?></h3>
        <?php if ($certificateChecks !== []) { ?>
            <p class="ohdear-check-section__lead">We verify your SSL certificate against common issues that could affect security or trust.</p>

            <?php if ($failedChecks !== []) { ?>
                <p class="ohdear-cert-checks__summary is-failed">
                    <?php $checkIcon(false); ?>
                    <?php echo Html::e(count($failedChecks).' of '.count($certificateChecks).' checks failed'); ?>
                </p>
                <ul class="ohdear-cert-checks">
                    <?php foreach ($failedChecks as $failedCheck) { ?>
                        <li>
                            <?php $checkIcon(false); ?>
                            <span class="ohdear-cert-checks__label"><?php echo Html::e((string) $failedCheck['label']); ?></span>
                            <span class="ohdear-cert-checks__message">
                                <?php echo Html::e((string) ($failedCheck['failure_message'] ?? '')); ?>
                                <?php if (! empty($failedCheck['involves_chain']) && $chainCertificates !== []) { ?>
                                    <a href="#ohdear-certificate-chain">See certificate chain.</a>
                                <?php } ?>
                            </span>
                        </li>
                    <?php } ?>
                </ul>
            <?php } ?>

            <?php if ($passedChecks !== [] && $hasCertificate) { ?>
                <details class="ohdear-disclosure">
                    <summary>
                        <?php $checkIcon(true); ?>
                        <?php echo Html::e(count($passedChecks).' '.($failedChecks === [] ? 'of '.count($certificateChecks) : 'other').' checks passed'); ?>
                    </summary>
                    <ul class="ohdear-cert-checks">
                        <?php foreach ($passedChecks as $passedCheck) { ?>
                            <li><?php $checkIcon(true); ?><span class="ohdear-cert-checks__label"><?php echo Html::e((string) $passedCheck['label']); ?></span></li>
                        <?php } ?>
                    </ul>
                </details>
            <?php } ?>

            <?php if (! $hasCertificate) { ?>
                <p class="ohdear-check-section__lead"><?php echo $chainCertificates !== [] ? 'No certificate was found.' : "We couldn't fetch the certificate for this site."; ?></p>
            <?php } ?>
        <?php } else {
            $pageEmptyState('No certificate data yet.');
        } ?>
    </section>

    <?php if ($hasCertificate) { ?>
        <section class="ohdear-section">
            <h3 class="ohdear-check-section__title">Main certificate details</h3>
            <p class="ohdear-check-section__lead">The certificate your server presented for this connection.</p>
            <dl class="ohdear-details">
                <dt>Issuer</dt><dd><?php echo Html::e((string) ($details['issuer'] ?? '—')); ?></dd>
                <dt>Valid from</dt><dd><?php echo Html::e($date($details['valid_from'] ?? null)); ?></dd>
                <dt>Valid until</dt><dd><?php echo Html::e($date($details['valid_until'] ?? null)); ?></dd>
                <?php if (isset($details['lifetime_in_days'])) { ?>
                    <dt>Lifetime</dt><dd><?php echo Html::e($details['lifetime_in_days'].' days'); ?></dd>
                <?php } ?>
                <?php if ($coveredDomains !== []) { ?>
                    <dt>Valid for domains</dt>
                    <dd>
                        <ul class="ohdear-cert-domains">
                            <?php foreach ($coveredDomains as $coveredDomain) { ?>
                                <li><?php echo Html::e($coveredDomain); ?></li>
                            <?php } ?>
                        </ul>
                    </dd>
                <?php } elseif (! empty($details['domain'])) { ?>
                    <dt>Domain</dt><dd><?php echo Html::e((string) $details['domain']); ?></dd>
                <?php } ?>
                <?php if (! empty($details['signature_algorithm'])) { ?>
                    <dt>Signature algorithm</dt><dd><?php echo Html::e((string) $details['signature_algorithm']); ?></dd>
                <?php } ?>
                <?php if (! empty($details['retrieved_from'])) { ?>
                    <dt>Retrieved from</dt><dd><?php echo Html::e((string) $details['retrieved_from']); ?></dd>
                <?php } ?>
            </dl>

            <?php if ($changes !== []) { ?>
                <h3 class="ohdear-check-section__title ohdear-cert-changes__title">Certificate changes detected</h3>
                <p class="ohdear-check-section__lead">What changed since the previous certificate we detected.</p>
                <dl class="ohdear-cert-changes">
                    <?php foreach ($changes as $change) { ?>
                        <div>
                            <dt><?php echo Html::e((string) $change['name']); ?></dt>
                            <dd><span>Old value</span><?php echo Html::e((string) $change['old']); ?></dd>
                            <dd><span>New value</span><?php echo Html::e((string) $change['new']); ?></dd>
                        </div>
                    <?php } ?>
                </dl>
            <?php } ?>
        </section>
    <?php } ?>

    <?php if ($chainCertificates !== []) { ?>
        <section class="ohdear-section" id="ohdear-certificate-chain">
            <h3 class="ohdear-check-section__title">Certificate chain</h3>
            <p class="ohdear-check-section__lead">
                When we connected to your server, we received these certificates.
                <a href="https://ohdear.app/docs/features/certificate-health-monitoring#certificate-chain-validation" target="_blank" rel="noopener noreferrer">Why the chain matters <span aria-hidden="true">&#8599;</span></a>
            </p>
            <p class="ohdear-cert-chain__verdict <?php echo $chainVerified ? 'is-passed' : 'is-failed'; ?>">
                <?php $checkIcon($chainVerified); ?>
                <span><?php echo $chainVerified ? 'Valid certificate chain' : 'Certificate chain could not be verified'; ?></span>
                <span class="ohdear-cert-chain__count"><?php echo Html::e(count($chainCertificates).' '.(count($chainCertificates) === 1 ? 'certificate' : 'certificates')); ?></span>
            </p>
            <ol class="ohdear-cert-chain">
                <?php
                $chainDepth = 0;
        foreach ($chainCertificates as $index => $chainCertificate) {
            $issuerMatches = ($chainCertificate['issuer_of_previous'] ?? null) === true;
            $chainDepth = $issuerMatches ? $chainDepth + 1 : 0;
            ?>
                    <li style="--ohdear-chain-depth: <?php echo (int) $chainDepth; ?>">
                        <span class="ohdear-cert-chain__number" aria-hidden="true">#<?php echo (int) $index + 1; ?></span>
                        <div class="ohdear-cert-chain__body<?php echo $issuerMatches ? ' is-issued' : ''; ?>">
                            <div class="ohdear-cert-chain__domain"><?php echo Html::e((string) $chainCertificate['domain']); ?></div>
                            <div class="ohdear-cert-chain__meta">
                                <?php if (! empty($chainCertificate['role'])) { ?>
                                    <strong><?php echo Html::e(ucfirst((string) $chainCertificate['role'])); ?></strong><span aria-hidden="true"> · </span>
                                <?php } ?>
                                Issuer: <?php echo Html::e((string) $chainCertificate['issuer']); ?>
                            </div>
                            <div class="ohdear-cert-chain__meta<?php echo ! empty($chainCertificate['is_expired']) ? ' is-failed' : ''; ?>">
                                <?php echo ! empty($chainCertificate['is_expired']) ? 'Expired on ' : 'Expires on '; ?><?php echo Html::e($date($chainCertificate['expires_at'] ?? null)); ?>
                            </div>
                            <?php if (($chainCertificate['issuer_of_previous'] ?? null) === false) { ?>
                                <p class="ohdear-cert-chain__warning">The previous certificate names a different issuer. The server may be sending certificates in the wrong order or an unrelated certificate.</p>
                            <?php } ?>
                        </div>
                    </li>
                <?php } ?>
            </ol>
            <?php if (! $chainVerified) { ?>
                <div class="ohdear-cert-chain__help">
                    <p>We couldn't verify the chain sent by your server. This result doesn't identify a specific missing certificate.</p>
                    <?php if ($monitorHost !== '') { ?>
                        <p>Check your server's full certificate chain with <a href="<?php echo Html::url('https://www.ssllabs.com/ssltest/analyze.html?d='.rawurlencode($monitorHost).'&hideResults=on'); ?>" target="_blank" rel="noopener noreferrer">SSL Labs <span aria-hidden="true">&#8599;</span></a>.</p>
                    <?php } ?>
                </div>
            <?php } ?>
        </section>
    <?php } ?>
</div>
