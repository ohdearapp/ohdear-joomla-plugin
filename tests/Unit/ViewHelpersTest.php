<?php

use OhDear\Component\OhDear\Administrator\ViewHelpers;

test('getScoreColor returns correct color', function (?float $score, string $expected) {
    expect(ViewHelpers::getScoreColor($score))->toBe($expected);
})->with([
    'null' => [null, '#94a3b8'],
    '100' => [100.0, '#10b981'],
    '90' => [90.0, '#10b981'],
    '89.9' => [89.9, '#f59e0b'],
    '50' => [50.0, '#f59e0b'],
    '49.9' => [49.9, '#ef4444'],
    '0' => [0.0, '#ef4444'],
]);

test('getScoreFillColor returns correct color', function (?float $score, string $expected) {
    expect(ViewHelpers::getScoreFillColor($score))->toBe($expected);
})->with([
    'null' => [null, '#f8fafc'],
    '100' => [100.0, '#ecfdf5'],
    '90' => [90.0, '#ecfdf5'],
    '89.9' => [89.9, '#fffbeb'],
    '50' => [50.0, '#fffbeb'],
    '49.9' => [49.9, '#fef2f2'],
    '0' => [0.0, '#fef2f2'],
]);

test('formatMs formats milliseconds correctly', function (?float $ms, string $expected) {
    expect(ViewHelpers::formatMs($ms))->toBe($expected);
})->with([
    'null' => [null, '—'],
    '0' => [0.0, '0 ms'],
    '500' => [500.0, '500 ms'],
    '999' => [999.0, '999 ms'],
    '1000' => [1000.0, '1.00 s'],
    '2500' => [2500.0, '2.50 s'],
]);

test('formatLighthouseMetricValue formats values correctly', function (?float $value, int $decimals, string $unit, string $expected) {
    expect(ViewHelpers::formatLighthouseMetricValue($value, $decimals, $unit))->toBe($expected);
})->with([
    'null' => [null, 0, 'ms', '?'],
    'integer with unit' => [630.0, 0, 'ms', '630 ms'],
    'decimal without unit' => [0.12, 2, '', '0.12'],
    'thousands separator' => [4407.08, 2, 'ms', '4 407.08 ms'],
]);

test('findLighthouseIssue returns matching issue', function () {
    $issues = [
        ['category' => 'performance', 'notificationThreshold' => 90],
        ['metric' => 'first-contentful-paint', 'notificationThreshold' => 100],
    ];

    expect(ViewHelpers::findLighthouseIssue($issues, 'category', 'performance'))
        ->toBe(['category' => 'performance', 'notificationThreshold' => 90]);

    expect(ViewHelpers::findLighthouseIssue($issues, 'metric', 'speed-index'))->toBeNull();
});

test('buildLighthouseIssueLabel formats issue badges', function () {
    expect(ViewHelpers::buildLighthouseIssueLabel([
        'category' => 'performance',
        'notificationThreshold' => 90,
    ]))->toBe('below expected 90');

    expect(ViewHelpers::buildLighthouseIssueLabel([
        'metric' => 'first-contentful-paint',
        'notificationThreshold' => 100,
    ], 'ms', 0))->toBe('above expected 100 ms');

    expect(ViewHelpers::buildLighthouseIssueLabel([
        'metric' => 'cumulative-layout-shift',
        'notificationThreshold' => 0.1,
    ], '', 2))->toBe('above expected 0.10');
});

test('resolveStatusClass maps results correctly', function (?string $result, ?string $summary, string $expected) {
    expect(ViewHelpers::resolveStatusClass($result, $summary))->toBe($expected);
})->with([
    'succeeded' => ['succeeded', null, 'ohdear-status--ok'],
    'ok' => ['ok', null, 'ohdear-status--ok'],
    'passed' => ['passed', null, 'ohdear-status--ok'],
    'failed' => ['failed', null, 'ohdear-status--err'],
    'error' => ['error', null, 'ohdear-status--err'],
    'down' => ['down', null, 'ohdear-status--err'],
    'warning' => ['warning', null, 'ohdear-status--warn'],
    'degraded' => ['degraded', null, 'ohdear-status--warn'],
    'pending' => ['pending', null, 'ohdear-status--pending'],
    'queued' => ['queued', null, 'ohdear-status--pending'],
    'running' => ['running', null, 'ohdear-status--pending'],
    'unknown no sum' => ['unknown', null, 'ohdear-status--pending'],
    'unknown w/ sum' => ['unknown', 'Something happened', 'ohdear-status--warn'],
]);

test('resolveStatusMessage maps results correctly', function (string $result, ?string $summary, string $expected) {
    expect(ViewHelpers::resolveStatusMessage('uptime', $result, $summary))->toBe($expected);
})->with([
    'ok default' => ['ok', null, 'No uptime issues found.'],
    'ok with summary' => ['ok', 'All good.', 'All good.'],
    'ok with label' => ['ok', 'None', 'No uptime issues found.'],
    'failed default' => ['failed', null, 'We found uptime issues.'],
    'failed w/ summary' => ['failed', 'Server down!', 'Server down!'],
    'failed w/ label' => ['failed', '1 found', 'We found uptime issues.'],
    'warning w/ label' => ['warning', 'Warning', 'There are warnings for uptime.'],
    'warning default' => ['warning', null, 'There are warnings for uptime.'],
    'pending' => ['pending', null, 'This check has been scheduled and results will be available soon'],
    'unknown default' => ['unknown', null, 'Status unknown'],
    'unknown w/ sum' => ['unknown', 'Custom message.', 'Custom message.'],
]);

test('buildTabData generates correct tab structure', function () {
    $tabs = ViewHelpers::buildTabData('index.php?option=com_ohdear', 'overview');

    expect(array_keys($tabs))->toBe([
        'overview', 'uptime', 'certificate-health', 'broken-links', 'mixed-content', 'lighthouse', 'scheduled-tasks',
        'application-health', 'sitemap', 'dns', 'domain', 'dns-blocklist', 'ports', 'settings',
    ]);

    // Active tab
    expect($tabs['overview'])
        ->class->toBe('menu__link is-active')
        ->ariaCurrent->toBe(' aria-current="page"');

    // Inactive tab
    expect($tabs['settings'])
        ->class->toBe('menu__link')
        ->ariaCurrent->toBe('');

    expect($tabs['settings']['url'])->toContain('&tab=settings');
});

test('overallStatusClass picks the worst check result', function () {
    expect(ViewHelpers::overallStatusClass([
        'uptime' => ['result' => 'succeeded'],
        'lighthouse' => ['result' => 'warning'],
        'broken_links' => ['result' => 'failed'],
    ]))->toBe('ohdear-status--err');

    expect(ViewHelpers::overallStatusClass([
        'uptime' => ['result' => 'succeeded'],
        'lighthouse' => ['result' => 'warning'],
    ]))->toBe('ohdear-status--warn');

    expect(ViewHelpers::overallStatusClass([
        'uptime' => ['result' => 'succeeded'],
        'dns' => ['result' => 'pending'],
    ]))->toBe('ohdear-status--ok');
});

test('overallStatusClass is pending without results', function () {
    expect(ViewHelpers::overallStatusClass([]))->toBe('ohdear-status--pending');
    expect(ViewHelpers::overallStatusClass([['result' => 'pending']]))->toBe('ohdear-status--pending');
});

test('alertTypeForStatusClass maps statuses to alert styles', function () {
    expect(ViewHelpers::alertTypeForStatusClass('ohdear-status--err'))->toBe('error');
    expect(ViewHelpers::alertTypeForStatusClass('ohdear-status--warn'))->toBe('warning');
    expect(ViewHelpers::alertTypeForStatusClass('ohdear-status--ok'))->toBe('success');
    expect(ViewHelpers::alertTypeForStatusClass('ohdear-status--pending'))->toBe('info');
});

test('checkedAgoLabel describes a run time and ignores missing values', function () {
    expect(ViewHelpers::checkedAgoLabel(gmdate('Y-m-d\\TH:i:s\\Z', time() - 300)))->toBe('Checked 5 mins ago');
    expect(ViewHelpers::checkedAgoLabel(null))->toBe('');
    expect(ViewHelpers::checkedAgoLabel(''))->toBe('');
    expect(ViewHelpers::checkedAgoLabel('not a date'))->toBe('');
});
