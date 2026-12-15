<?php

use OhDear\Component\OhDear\Administrator\OverviewRows;

function ranCheck(string $result, string $summary = ''): array
{
    return ['result' => $result, 'summary' => $summary, 'endedAt' => '2026-12-04 05:02:11'];
}

test('status maps check results to the row status', function (?string $result, string $status) {
    expect(OverviewRows::status($result))->toBe($status);
})->with([
    ['succeeded', 'ok'],
    ['warning', 'warn'],
    ['failed', 'err'],
    ['errored-or-timed-out', 'errored'],
    ['pending', 'pending'],
    [null, 'pending'],
]);

test('a check that has not run yet is waiting for results', function () {
    $summary = OverviewRows::summarize('lighthouse', ['result' => 'pending', 'endedAt' => null], []);

    expect($summary)->toBe(['headline' => null, 'details' => null, 'message' => 'Waiting for first results.']);
});

test('an errored run says so', function () {
    expect(OverviewRows::summarize('broken_links', ranCheck('errored-or-timed-out'), [])['message'])
        ->toBe('The last check errored or timed out.');
});

test('broken links name the count and the first three links', function () {
    $rows = [
        ['crawled_url' => 'https://example.com/a', 'status_code' => 404],
        ['crawled_url' => 'https://example.com/b?x=1', 'status_code' => 500],
        ['crawled_url' => 'https://example.com/wp-admin/', 'status_code' => null],
        ['crawled_url' => 'https://example.com/d', 'status_code' => 404],
    ];

    expect(OverviewRows::summarize('broken_links', ranCheck('failed'), $rows))->toBe([
        'headline' => '4 broken links',
        'details' => '404 on /a, 500 on /b?x=1, Error on /wp-admin/',
        'message' => null,
    ]);
});

test('no broken links counts the crawled links', function () {
    expect(OverviewRows::summarize('broken_links', ranCheck('succeeded'), [], 3197))->toBe([
        'headline' => 'No broken links',
        'details' => 'All 3 197 crawled links work',
        'message' => null,
    ]);
});

test('mixed content names the pages it was found on', function () {
    $rows = [
        ['found_on_url' => 'https://example.com/', 'mixed_content_url' => 'http://cdn.example.com/a.js'],
        ['found_on_url' => 'https://example.com/', 'mixed_content_url' => 'http://cdn.example.com/b.js'],
        ['found_on_url' => 'https://example.com/blog', 'mixed_content_url' => 'http://cdn.example.com/c.png'],
    ];

    expect(OverviewRows::summarize('mixed_content', ranCheck('failed'), $rows))->toMatchArray([
        'headline' => '3 insecure resources',
        'details' => 'Loaded over http:// on the homepage, /blog',
    ]);
});

test('no mixed content counts the crawled pages', function () {
    expect(OverviewRows::summarize('mixed_content', ranCheck('succeeded'), [], 13)['details'])
        ->toBe('All 13 crawled pages load over https://');
});

test('lighthouse within limits', function () {
    expect(OverviewRows::summarize('lighthouse', ranCheck('succeeded'), ['performance_score' => 95, 'issues' => []]))->toMatchArray([
        'headline' => 'Within your limits',
        'details' => 'No score or timing crossed your alert thresholds',
    ]);
});

test('lighthouse names a single crossed limit', function (array $issue, string $headline) {
    $issue['message'] = 'Message.';

    expect(OverviewRows::summarize('lighthouse', ranCheck('failed'), ['issues' => [$issue]])['headline'])->toBe($headline);
})->with([
    [['category' => 'performance', 'notificationThreshold' => 80], 'Performance below 80'],
    [['category' => 'best-practices', 'notificationThreshold' => 90], 'Best practices below 90'],
    [['metric' => 'largest-contentful-paint', 'notificationThreshold' => 2500], 'Largest contentful paint too high'],
]);

test('lighthouse counts several crossed limits and joins their messages', function () {
    $report = ['issues' => [
        ['category' => 'performance', 'notificationThreshold' => 80, 'message' => 'The performance score of 62 is below the threshold of 80.'],
        ['metric' => 'largest-contentful-paint', 'notificationThreshold' => 2500, 'message' => 'LCP is too high.'],
    ]];

    expect(OverviewRows::summarize('lighthouse', ranCheck('failed'), $report))->toMatchArray([
        'headline' => '2 limits crossed',
        'details' => 'The performance score of 62 is below the threshold of 80. LCP is too high.',
    ]);
});

test('application health counts failing checks and says what is wrong', function () {
    $rows = [
        ['label' => 'Database Connectivity', 'status' => 'ok', 'short_summary' => 'Connected'],
        ['label' => 'Plugin Updates', 'status' => 'warning', 'message' => '2 plugins have updates available.', 'short_summary' => '2 updates'],
        ['label' => 'WP Cron Status', 'status' => 'failed', 'message' => '', 'short_summary' => 'Delayed'],
    ];

    expect(OverviewRows::summarize('application_health', ranCheck('warning'), $rows))->toMatchArray([
        'headline' => '2 of 3 failing',
        'details' => 'Plugin Updates: 2 plugins have updates available. WP Cron Status: Delayed.',
    ]);
});

test('healthy application health shows the reported values and skips plain ok', function () {
    $rows = [
        ['label' => 'Database', 'status' => 'ok', 'short_summary' => 'ok'],
        ['label' => 'Free Disk Space', 'status' => 'ok', 'short_summary' => '3 GB free'],
    ];

    expect(OverviewRows::summarize('application_health', ranCheck('succeeded'), $rows))->toMatchArray([
        'headline' => 'All 2 checks OK',
        'details' => 'Free Disk Space: 3 GB free',
    ]);
});

test('an issue without details falls back to a short summary from Oh Dear', function () {
    expect(OverviewRows::summarize('lighthouse', ranCheck('failed', 'Score too low'), [])['headline'])->toBe('Score too low');
    expect(OverviewRows::summarize('lighthouse', ranCheck('failed', str_repeat('long ', 10)), [])['headline'])->toBe('Issue detected');
});

// --- the checks added with their own tabs ---

function isoIn(int $seconds): string
{
    return gmdate('Y-m-d\TH:i:s\Z', time() + $seconds);
}

test('uptime is up with its share of the past week, or down since the ongoing downtime', function () {
    $now = time();

    // An hour down in the past week.
    $periods = [['started_at' => gmdate('Y-m-d H:i:s', $now - 7200), 'ended_at' => gmdate('Y-m-d H:i:s', $now - 3600)]];
    expect(OverviewRows::summarize('uptime', ranCheck('succeeded'), $periods))
        ->toMatchArray(['headline' => 'Site is up', 'details' => '99.404% past 7 days']);
    expect(OverviewRows::summarize('uptime', ranCheck('succeeded'), [])['details'])->toBe('100% past 7 days');

    $ongoing = [['started_at' => gmdate('Y-m-d H:i:s', $now - 7200), 'ended_at' => null]];
    expect(OverviewRows::summarize('uptime', ranCheck('failed'), $ongoing))
        ->toMatchArray(['headline' => 'Site is down', 'details' => 'Down since 2 hours ago']);
});

test('uptime percentage only counts downtime inside the window', function () {
    $periods = [
        ['started_at' => '2026-01-01T00:00:00Z', 'ended_at' => '2026-01-01T06:00:00Z'],
        ['started_at' => '2025-12-31T18:00:00Z', 'ended_at' => '2026-01-01T00:00:00Z'],
    ];
    $from = strtotime('2026-01-01T00:00:00Z');

    expect(OverviewRows::uptimePercentage($periods, $from, $from + 86400))->toBe(75.0);
    expect(OverviewRows::formatPercentage(99.99999))->toBe('99.999%');
});

test('certificate health names its expiry, or the first failed check', function () {
    $data = [
        'certificate_details' => ['issuer' => "Let's Encrypt", 'valid_until' => isoIn(90 * 86400)],
        'certificate_checks' => [['type' => 'expires_soon', 'label' => 'Expires soon', 'passed' => true], ['type' => 'sha1', 'label' => 'Uses SHA-1', 'passed' => false]],
    ];

    expect(OverviewRows::summarize('certificate_health', ranCheck('succeeded'), $data))
        ->toMatchArray(['headline' => 'Valid certificate']);
    expect(OverviewRows::summarize('certificate_health', ranCheck('succeeded'), $data)['details'])->toStartWith('Expires in 3 months, on ');
    expect(OverviewRows::summarize('certificate_health', ranCheck('failed'), $data)['headline'])->toBe('Uses SHA-1');
});

test('scheduled tasks count the failing ones and name them', function () {
    $tasks = [
        ['name' => 'backup', 'latest_result' => 'pingFailed', 'latest_result_label' => 'failed', 'latest_ping_at' => isoIn(-300)],
        ['name' => 'emails', 'latest_result' => 'pingFinished', 'latest_result_label' => 'ok', 'latest_ping_at' => isoIn(-60)],
    ];

    expect(OverviewRows::summarize('cron', ranCheck('failed'), $tasks))
        ->toMatchArray(['headline' => '1 of 2 tasks failing', 'details' => 'backup: failed']);

    $tasks[0]['latest_result'] = 'pingFinished';
    expect(OverviewRows::summarize('cron', ranCheck('succeeded'), $tasks))
        ->toMatchArray(['headline' => 'On schedule', 'details' => '2 tasks, last ping 1 min ago']);

    $waiting = [['name' => 'a', 'latest_result' => ''], ['name' => 'b', 'latest_result' => 'pingFinished']];
    expect(OverviewRows::summarize('cron', ranCheck('succeeded'), $waiting))
        ->toMatchArray(['headline' => '1 of 2 on schedule', 'details' => '1 task waiting for a first ping']);
});

test('sitemap groups its issues by title', function () {
    $data = [
        'totalUrlCount' => 1234,
        'sitemaps' => [['url' => 'https://example.com/sitemap.xml', 'urlCount' => 1234]],
        // The API and MCP name issues by class, without the title the app shows.
        'issues' => [
            ['name' => 'FailedUrlResponse', 'url' => 'https://example.com/a', 'responseCode' => 404],
            ['name' => 'FailedUrlResponse', 'url' => 'https://example.com/b', 'responseCode' => 500],
            ['name' => 'SitemapContainsInvalidXml'],
        ],
    ];

    expect(OverviewRows::summarize('sitemap', ranCheck('failed'), $data))
        ->toMatchArray(['headline' => '3 issues found', 'details' => 'Failed URL response (2), Invalid XML (1)']);

    $data['issues'] = [];
    expect(OverviewRows::summarize('sitemap', ranCheck('succeeded'), $data))
        ->toMatchArray(['headline' => 'No issues found', 'details' => '1 234 URLs in 1 sitemap']);
});

test('dns names its problems, or since when the records are unchanged', function () {
    $item = ['created_at' => '2026-11-02T10:00:00Z', 'issues' => [['name' => 'CouldNotFindAnyDnsRecords']]];

    expect(OverviewRows::summarize('dns', ranCheck('failed'), [$item]))
        ->toMatchArray(['headline' => '1 DNS problem', 'details' => 'Could not find any dns records']);

    $item['issues'] = [];
    expect(OverviewRows::summarize('dns', ranCheck('succeeded'), [$item]))
        ->toMatchArray(['headline' => 'Resolving correctly', 'details' => 'Records unchanged since Nov 2, 2026']);
});

test('domain is registered until it expires', function () {
    $expires = time() + 400 * 86400;

    expect(OverviewRows::summarize('domain', ranCheck('succeeded'), ['expires_at' => gmdate('Y-m-d\TH:i:s\Z', $expires)]))
        ->toMatchArray(['headline' => 'Registered', 'details' => 'Expires in 1 year, on '.gmdate('M j, Y', $expires)]);

    $soon = time() + 10 * 86400 + 60;
    expect(OverviewRows::summarize('domain', ranCheck('warning', 'Warning'), ['expires_at' => gmdate('Y-m-d\TH:i:s\Z', $soon)])['headline'])
        ->toBe('Expires in 10 days');
});

test('dns blocklist names where it is listed, or what it checked', function () {
    $item = [
        'checked_domain' => 'example.com',
        'resolved_ips' => ['1.2.3.4'],
        'blocklist_results' => [
            ['provider' => 'spamhaus', 'listed' => true, 'query_target' => '1.2.3.4'],
            ['provider' => 'spamhaus', 'listed' => false, 'query_target' => 'example.com'],
            ['provider' => 'surbl', 'listed' => false, 'timed_out' => true],
        ],
    ];

    expect(OverviewRows::summarize('dns_blocklist', ranCheck('failed'), [$item]))
        ->toMatchArray(['headline' => 'Listed on 1 blocklist', 'details' => 'spamhaus (1.2.3.4)']);

    $item['blocklist_results'][0]['listed'] = false;
    expect(OverviewRows::summarize('dns_blocklist', ranCheck('succeeded'), [$item]))
        ->toMatchArray(['headline' => 'Not listed', 'details' => 'Checked 2 blocklists for example.com and 1.2.3.4. 1 blocklist did not answer']);
});

test('open ports list what is open, or the unexpected change', function () {
    expect(OverviewRows::summarize('ports', ranCheck('succeeded'), [['open_ports' => [80, 443, 9000], 'issues' => []]]))
        ->toMatchArray(['headline' => 'As expected', 'details' => 'Open: 80 (HTTP), 443 (HTTPS), 9000']);
    expect(OverviewRows::summarize('ports', ranCheck('succeeded'), [['open_ports' => [], 'issues' => []]]))
        ->toMatchArray(['headline' => 'No open ports']);
    expect(OverviewRows::summarize('ports', ranCheck('failed'), [['open_ports' => [22], 'issues' => [['name' => 'UnexpectedOpenPort', 'ports' => [22]]]]]))
        ->toMatchArray(['headline' => 'Unexpected port change', 'details' => 'Unexpected open port: 22 (SSH)']);
});

test('dns record values read from either connection', function () {
    expect(OverviewRows::dnsRecordValue(['value' => '1.2.3.4']))->toBe('1.2.3.4');
    expect(OverviewRows::dnsRecordValue(['type' => 'MX', 'pri' => 10, 'target' => 'mx.example.com']))->toBe('10 mx.example.com');
    expect(OverviewRows::dnsRecordValue(['type' => 'TXT', 'txt' => 'v=spf1']))->toBe('v=spf1');
});
