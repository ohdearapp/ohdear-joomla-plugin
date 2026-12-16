<?php

/**
 * @copyright   (C) 2026 Oh Dear
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

namespace OhDear\Component\OhDear\Administrator;

defined('_JEXEC') or exit;
/**
 * What one row of the overview says about a check, worded like the checks overview in the Oh Dear app:
 * a short verdict ("No broken links", "2 of 6 failing") with the context behind it ("All 13 crawled links work").
 */
final class OverviewRows
{
    /**
     * The checks the extension has a tab for, in the app's order. 'report' is the check's page in Oh Dear,
     * under /monitors/{id}/.
     */
    public const CHECKS = [
        'uptime' => [
            'title' => 'Uptime',
            'tab' => 'uptime',
            'report' => 'check/uptime/report',
            'docs' => 'https://ohdear.app/docs/features/uptime-and-performance-monitoring',
            'description' => 'Know when your site goes down and comes back up.',
        ],
        'certificate_health' => [
            'title' => 'Certificate health',
            'tab' => 'certificate-health',
            'report' => 'check/certificate-health/report',
            'docs' => 'https://ohdear.app/docs/features/certificate-health-monitoring',
            'description' => 'Get alerts for SSL certificate issues and upcoming expiry.',
        ],
        'broken_links' => [
            'title' => 'Broken links',
            'tab' => 'broken-links',
            'report' => 'check/broken-links/report',
            'docs' => 'https://ohdear.app/docs/features/broken-links-detection',
            'description' => 'Find broken links before your visitors do.',
        ],
        'mixed_content' => [
            'title' => 'Mixed content',
            'tab' => 'mixed-content',
            'report' => 'check/mixed-content/report',
            'docs' => 'https://ohdear.app/docs/features/mixed-content-reporting',
            'description' => 'Find insecure resources on your HTTPS pages.',
        ],
        'lighthouse' => [
            'title' => 'Lighthouse',
            'tab' => 'lighthouse',
            'report' => 'check/lighthouse/latest',
            'docs' => 'https://ohdear.app/docs/features/lighthouse-seo-monitoring',
            'description' => 'Track performance, accessibility, and SEO with Lighthouse.',
        ],
        'cron' => [
            'title' => 'Scheduled tasks',
            'tab' => 'scheduled-tasks',
            'report' => 'check/scheduled-tasks/list',
            'docs' => 'https://ohdear.app/docs/features/cron-job-monitoring',
            'description' => 'Know when a scheduled task runs late or fails.',
        ],
        'application_health' => [
            'title' => 'Application health',
            'tab' => 'application-health',
            'report' => 'check/application-health/run',
            'docs' => 'https://ohdear.app/docs/features/application-health-monitoring',
            'description' => 'Get alerts when your site, its plugins, or its server need attention.',
        ],
        'sitemap' => [
            'title' => 'Sitemap',
            'tab' => 'sitemap',
            'report' => 'check/sitemap/report',
            'docs' => 'https://ohdear.app/docs/features/sitemap-monitoring',
            'description' => 'Catch sitemap errors and links to broken pages.',
        ],
        'dns' => [
            'title' => 'DNS',
            'tab' => 'dns',
            'report' => 'check/dns/latest',
            'docs' => 'https://ohdear.app/docs/features/dns-monitoring',
            'description' => 'Get alerts for DNS problems and record changes.',
        ],
        'domain' => [
            'title' => 'Domain',
            'tab' => 'domain',
            'report' => 'check/domain/report',
            'docs' => 'https://ohdear.app/docs/features/domain-name-monitoring',
            'description' => 'Get a reminder before your domain name expires.',
        ],
        'dns_blocklist' => [
            'title' => 'DNS blocklist',
            'tab' => 'dns-blocklist',
            'report' => 'check/dns-blocklist/report',
            'docs' => 'https://ohdear.app/docs/features/dns-blocklist-monitoring',
            'description' => 'Know when your domain or IP appears on a security blocklist.',
        ],
        'ports' => [
            'title' => 'Open ports',
            'tab' => 'ports',
            'report' => 'check/ports/report',
            'docs' => 'https://ohdear.app/docs/features/open-ports-monitoring',
            'description' => 'Know when a TCP port opens or closes unexpectedly.',
        ],
    ];

    /** The app's titles for sitemap issues, which the API and MCP name by class only. */
    private const SITEMAP_ISSUE_TITLES = [
        'CouldNotLoadCheckUrl' => 'Could not load sitemap url',
        'CouldNotLoadSitemapIndex' => 'Could not load sitemap index',
        'EmptyUrl' => 'Empty URL',
        'FailedUrlResponse' => 'Failed URL response',
        'InvalidChangeFrequency' => 'Invalid change frequency',
        'InvalidPriority' => 'Invalid priority',
        'InvalidUrl' => 'Invalid URL',
        'NonUniqueUrl' => 'Non-unique URL',
        'SitemapContainsInvalidXml' => 'Invalid XML',
        'SitemapContainsTooManyUrls' => 'Too many URLs',
        'SitemapIsEmpty' => 'Empty sitemap',
    ];

    /** Names for the ports people recognise, like the app's CommonPort. */
    private const PORT_NAMES = [
        21 => 'FTP', 22 => 'SSH', 25 => 'SMTP', 53 => 'DNS', 80 => 'HTTP', 110 => 'POP3', 143 => 'IMAP',
        443 => 'HTTPS', 465 => 'SMTPS', 587 => 'Submission', 993 => 'IMAPS', 995 => 'POP3S', 3306 => 'MySQL',
        5432 => 'PostgreSQL', 6379 => 'Redis', 8080 => 'HTTP alt', 8443 => 'HTTPS alt', 27017 => 'MongoDB',
    ];

    private const CATEGORY_LABELS = [
        'performance' => 'Performance',
        'accessibility' => 'Accessibility',
        'best-practices' => 'Best practices',
        'seo' => 'SEO',
    ];

    private const METRIC_LABELS = [
        'first-contentful-paint' => 'First contentful paint',
        'speed-index' => 'Speed index',
        'interactive' => 'Time to interactive',
        'largest-contentful-paint' => 'Largest contentful paint',
        'total-blocking-time' => 'Total blocking time',
        'cumulative-layout-shift' => 'Cumulative layout shift',
    ];

    /**
     * The status of a check, as the row shows it: ok, warn, err, errored or pending.
     */
    public static function status(?string $result): string
    {
        return match (strtolower((string) $result)) {
            'succeeded', 'ok', 'passed' => 'ok',
            'warning', 'degraded' => 'warn',
            'failed', 'error', 'down' => 'err',
            'errored-or-timed-out' => 'errored',
            default => 'pending',
        };
    }

    /**
     * The verdict for one check: a headline with optional details, or a muted message when there is no verdict to give.
     *
     * @param  array<string, mixed>  $check  normalized check with 'result', 'summary' and 'endedAt'
     * @param  array<array-key, mixed>  $data  the check's report: rows for broken links, mixed content and
     *                                         application health, the report itself for Lighthouse
     * @return array{headline: ?string, details: ?string, message: ?string}
     */
    public static function summarize(string $type, array $check, array $data, ?int $crawledTotal = null): array
    {
        $status = self::status(isset($check['result']) ? (string) $check['result'] : null);

        if ($status === 'pending' || empty($check['endedAt'])) {
            return self::message('Waiting for first results.');
        }

        if ($status === 'errored') {
            return self::message('The last check errored or timed out.');
        }

        $hasIssue = in_array($status, ['warn', 'err'], true);

        $summary = match ($type) {
            'uptime' => self::uptime($data, $hasIssue),
            'certificate_health' => self::certificate($data, $hasIssue, (string) ($check['summary'] ?? '')),
            'cron' => self::scheduledTasks($data, $hasIssue),
            'sitemap' => self::sitemap($data, $hasIssue),
            'dns' => self::dns($data, $hasIssue),
            'domain' => self::domain($data, $hasIssue, (string) ($check['summary'] ?? '')),
            'dns_blocklist' => self::dnsBlocklist($data, $hasIssue),
            'ports' => self::ports($data, $hasIssue),
            'broken_links' => self::brokenLinks($data, $hasIssue, $crawledTotal),
            'mixed_content' => self::mixedContent($data, $hasIssue, $crawledTotal),
            'lighthouse' => self::lighthouse($data, $hasIssue),
            'application_health' => self::applicationHealth($data, $hasIssue),
            default => null,
        };

        if ($summary !== null) {
            return $summary + ['message' => null];
        }

        if ($hasIssue) {
            // Like the app: a short summary from Oh Dear names the problem; anything longer reads badly as a verdict.
            $cause = trim((string) ($check['summary'] ?? ''));

            return self::verdict($cause !== '' && mb_strlen($cause) <= 30 ? $cause : 'Issue detected');
        }

        return self::message('No results available.');
    }

    /**
     * @param  array<array-key, mixed>  $rows
     * @return array{headline: string, details: ?string}|null
     */
    private static function brokenLinks(array $rows, bool $hasIssue, ?int $crawledTotal): ?array
    {
        $links = array_values(array_filter($rows, 'is_array'));

        if ($links !== []) {
            $examples = array_map(
                static fn(array $link) => (($link['status_code'] ?? null) ?: 'Error').' on '.self::path((string) ($link['crawled_url'] ?? '')),
                array_slice($links, 0, 3),
            );

            return self::verdict(self::plural(count($links), 'broken link'), implode(', ', $examples));
        }

        if ($hasIssue) {
            return null;
        }

        return self::verdict('No broken links', $crawledTotal ? 'All '.self::number($crawledTotal).' crawled links work' : null);
    }

    /**
     * @param  array<array-key, mixed>  $rows
     * @return array{headline: string, details: ?string}|null
     */
    private static function mixedContent(array $rows, bool $hasIssue, ?int $crawledTotal): ?array
    {
        $items = array_values(array_filter($rows, 'is_array'));

        if ($items !== []) {
            $pages = array_values(array_unique(array_map(
                static function (array $item) {
                    $path = self::path((string) ($item['found_on_url'] ?? ''));

                    return in_array($path, ['', '/'], true) ? 'the homepage' : $path;
                },
                $items,
            )));
            $more = count($pages) > 3 ? ' and '.(count($pages) - 3).' more pages' : '';

            return self::verdict(
                count($items).' insecure '.(count($items) === 1 ? 'resource' : 'resources'),
                'Loaded over http:// on '.implode(', ', array_slice($pages, 0, 3)).$more,
            );
        }

        if ($hasIssue) {
            return null;
        }

        return self::verdict(
            'No mixed content',
            $crawledTotal ? 'All '.self::number($crawledTotal).' crawled '.($crawledTotal === 1 ? 'page loads' : 'pages load').' over https://' : null,
        );
    }

    /**
     * @param  array<array-key, mixed>  $report
     * @return array{headline: string, details: ?string}|null
     */
    private static function lighthouse(array $report, bool $hasIssue): ?array
    {
        if ($report === []) {
            return null;
        }

        $issues = array_values(array_filter(is_array($report['issues'] ?? null) ? $report['issues'] : [], 'is_array'));

        if ($issues === []) {
            return $hasIssue ? null : self::verdict('Within your limits', 'No score or timing crossed your alert thresholds');
        }

        $details = implode(' ', array_filter(array_map(
            static fn(array $issue) => is_string($issue['message'] ?? null) ? $issue['message'] : null,
            $issues,
        )));

        if (count($issues) > 1) {
            return self::verdict(count($issues).' limits crossed', $details !== '' ? $details : null);
        }

        $issue = $issues[0];
        $headline = 'Limit crossed';
        if (isset($issue['category'], $issue['notificationThreshold'])) {
            $category = self::CATEGORY_LABELS[$issue['category']] ?? ucfirst((string) $issue['category']);
            $headline = $category.' below '.self::number((float) $issue['notificationThreshold']);
        } elseif (isset($issue['metric'])) {
            $headline = (self::METRIC_LABELS[$issue['metric']] ?? ucfirst(str_replace('-', ' ', (string) $issue['metric']))).' too high';
        }

        return self::verdict($headline, $details !== '' ? $details : null);
    }

    /**
     * @param  array<array-key, mixed>  $rows
     * @return array{headline: string, details: ?string}|null
     */
    private static function applicationHealth(array $rows, bool $hasIssue): ?array
    {
        $checks = array_values(array_filter($rows, 'is_array'));

        if ($checks === []) {
            return null;
        }

        $name = static fn(array $check) => (string) (($check['label'] ?? '') ?: ($check['name'] ?? ''));
        $failing = array_values(array_filter(
            $checks,
            static fn(array $check) => ! in_array(strtolower((string) ($check['status'] ?? '')), ['ok', 'skipped', ''], true),
        ));

        if ($failing !== []) {
            $details = array_map(static function (array $check) use ($name) {
                $message = rtrim(trim((string) (($check['message'] ?? '') ?: ($check['short_summary'] ?? ''))), '.');

                return $message === '' ? $name($check).'.' : $name($check).': '.$message.'.';
            }, $failing);

            return self::verdict(count($failing).' of '.count($checks).' failing', implode(' ', $details));
        }

        if ($hasIssue) {
            return null;
        }

        // The values the site reported, like "Free Disk Space: 3 GB free", show how much room is left before a check fails.
        $values = [];
        foreach ($checks as $check) {
            $value = trim((string) ($check['short_summary'] ?? ''));
            if (! in_array(strtolower($value), ['', 'ok'], true)) {
                $values[] = $name($check).': '.$value;
            }
        }

        return self::verdict(
            count($checks) === 1 ? 'Health check OK' : 'All '.count($checks).' checks OK',
            $values !== [] ? implode(', ', $values) : null,
        );
    }

    /**
     * The share of a window the site was up, from its downtime periods: 100 minus the downtime inside the window.
     * A period still going on counts until $to.
     *
     * @param  array<array-key, mixed>  $periods  downtime periods with 'started_at' and 'ended_at'
     */
    public static function uptimePercentage(array $periods, int $from, int $to): float
    {
        if ($to <= $from) {
            return 100.0;
        }

        $down = 0;
        foreach ($periods as $period) {
            if (! is_array($period)) {
                continue;
            }
            $start = self::timestamp($period['started_at'] ?? null);
            if ($start === null) {
                continue;
            }
            $end = self::timestamp($period['ended_at'] ?? null) ?? $to;
            $down += max(0, min($end, $to) - max($start, $from));
        }

        return max(0.0, 100 - ($down / ($to - $from) * 100));
    }

    /**
     * "99.947%", or "100%" when there was no downtime, like the app.
     */
    public static function formatPercentage(float $percentage): string
    {
        return $percentage >= 100.0 ? '100%' : number_format(floor($percentage * 1000) / 1000, 3).'%';
    }

    /**
     * The port with its common name, like "443 (HTTPS)".
     */
    public static function formatPort(int $port): string
    {
        return isset(self::PORT_NAMES[$port]) ? $port.' ('.self::PORT_NAMES[$port].')' : (string) $port;
    }

    /**
     * A sitemap issue's title, like the app shows it.
     *
     * @param  array<string, mixed>  $issue
     */
    public static function sitemapIssueTitle(array $issue): string
    {
        if (isset($issue['title']) && is_string($issue['title']) && $issue['title'] !== '') {
            return $issue['title'];
        }

        $name = (string) ($issue['name'] ?? '');

        return self::SITEMAP_ISSUE_TITLES[$name] ?? ($name !== '' ? self::issueText(['name' => $name]) : 'Issue');
    }

    /**
     * A DNS record's value: the API gives the parts per record type, the MCP tool a single string.
     *
     * @param  array<string, mixed>  $record
     */
    public static function dnsRecordValue(array $record): string
    {
        if (isset($record['value']) && is_scalar($record['value']) && (string) $record['value'] !== '') {
            return (string) $record['value'];
        }

        $priority = isset($record['pri']) && is_scalar($record['pri']) ? $record['pri'].' ' : '';
        foreach (['ip', 'ipv6', 'target', 'txt', 'mname'] as $key) {
            if (isset($record[$key]) && is_scalar($record[$key]) && (string) $record[$key] !== '') {
                return $priority.$record[$key];
            }
        }

        return '';
    }

    /**
     * What a DNS or ports issue says: its message when it has one, otherwise its name in words.
     *
     * @param  array<string, mixed>  $issue
     */
    public static function issueText(array $issue): string
    {
        if (isset($issue['message']) && is_string($issue['message']) && $issue['message'] !== '') {
            return $issue['message'];
        }

        $name = (string) ($issue['name'] ?? 'Issue');
        $text = ucfirst(strtolower(trim((string) preg_replace('/(?<!^)[A-Z]/', ' $0', $name))));
        $ports = is_array($issue['ports'] ?? null) ? $issue['ports'] : [];

        return $ports === [] ? $text : $text.': '.implode(', ', array_map(static fn($port) => self::formatPort((int) $port), $ports));
    }

    /**
     * @param  array<array-key, mixed>  $periods
     * @return array{headline: string, details: ?string}|null
     */
    private static function uptime(array $periods, bool $hasIssue): ?array
    {
        if ($hasIssue) {
            foreach ($periods as $period) {
                if (is_array($period) && empty($period['ended_at']) && ($start = self::timestamp($period['started_at'] ?? null)) !== null) {
                    return self::verdict('Site is down', 'Down since '.self::ago($start));
                }
            }

            return null;
        }

        $now = time();

        return self::verdict('Site is up', self::formatPercentage(self::uptimePercentage($periods, $now - 7 * 86400, $now)).' past 7 days');
    }

    /**
     * @param  array<array-key, mixed>  $data
     * @return array{headline: string, details: ?string}|null
     */
    private static function certificate(array $data, bool $hasIssue, string $checkSummary): ?array
    {
        $details = is_array($data['certificate_details'] ?? null) ? $data['certificate_details'] : [];
        $expiresAt = self::timestamp($details['valid_until'] ?? null);
        if ($expiresAt === null) {
            return null;
        }

        $expiry = self::expiry($expiresAt);

        if ($hasIssue) {
            $failed = array_values(array_filter(
                is_array($data['certificate_checks'] ?? null) ? $data['certificate_checks'] : [],
                static fn($check) => is_array($check) && isset($check['passed']) && ! $check['passed'],
            ));
            $headline = $failed !== [] ? (string) ($failed[0]['label'] ?? '') : '';

            return self::verdict(self::shortLabel($headline !== '' ? $headline : $checkSummary, 'Certificate problem'), $expiry);
        }

        return self::verdict('Valid certificate', $expiry);
    }

    /**
     * @param  array<array-key, mixed>  $rows
     * @return array{headline: string, details: ?string}|null
     */
    private static function scheduledTasks(array $rows, bool $hasIssue): ?array
    {
        $tasks = array_values(array_filter($rows, 'is_array'));
        if ($tasks === []) {
            return null;
        }

        $failing = array_values(array_filter($tasks, static fn(array $task) => self::taskIsFailing($task)));
        if ($failing !== []) {
            return self::verdict(
                count($failing).' of '.count($tasks).' '.(count($tasks) === 1 ? 'task' : 'tasks').' failing',
                implode(', ', array_map(static fn(array $task) => $task['name'].': '.($task['latest_result_label'] ?: 'failed'), $failing)),
            );
        }

        if ($hasIssue) {
            return null;
        }

        $waiting = array_filter($tasks, static fn(array $task) => empty($task['latest_result']));
        if (count($waiting) === count($tasks)) {
            return self::verdict('Waiting for pings', 'No task has pinged yet. Each task is judged after its first ping.');
        }

        if ($waiting !== []) {
            return self::verdict(
                (count($tasks) - count($waiting)).' of '.count($tasks).' on schedule',
                self::plural(count($waiting), 'task').' waiting for a first ping',
            );
        }

        $latestPing = max(array_map(static fn(array $task) => self::timestamp($task['latest_ping_at'] ?? null) ?? 0, $tasks));
        $details = self::plural(count($tasks), 'task');
        if ($latestPing > 0) {
            $details .= ', last ping '.self::ago($latestPing);
        }

        return self::verdict('On schedule', $details);
    }

    /**
     * A task fails when its latest log item is anything but a finished ping, like the app.
     *
     * @param  array<string, mixed>  $task
     */
    public static function taskIsFailing(array $task): bool
    {
        $result = (string) ($task['latest_result'] ?? '');

        return $result !== '' && ! in_array($result, ['pingFinished', 'pingStarted'], true);
    }

    /**
     * @param  array<array-key, mixed>  $data
     * @return array{headline: string, details: ?string}|null
     */
    private static function sitemap(array $data, bool $hasIssue): ?array
    {
        if ($data === []) {
            return null;
        }

        $issues = array_values(array_filter(is_array($data['issues'] ?? null) ? $data['issues'] : [], 'is_array'));
        if ($issues !== []) {
            $byTitle = [];
            foreach ($issues as $issue) {
                $title = self::sitemapIssueTitle($issue);
                $byTitle[$title] = ($byTitle[$title] ?? 0) + 1;
            }

            return self::verdict(
                self::plural(count($issues), 'issue').' found',
                implode(', ', array_map(static fn(string $title, int $count) => "{$title} ({$count})", array_keys($byTitle), $byTitle)),
            );
        }

        if ($hasIssue) {
            return null;
        }

        $sitemapCount = count(is_array($data['sitemaps'] ?? null) ? $data['sitemaps'] : []);

        return self::verdict('No issues found', self::number((int) ($data['totalUrlCount'] ?? 0)).' URLs in '.self::plural($sitemapCount, 'sitemap'));
    }

    /**
     * @param  array<array-key, mixed>  $rows  DNS history items, newest first
     * @return array{headline: string, details: ?string}|null
     */
    private static function dns(array $rows, bool $hasIssue): ?array
    {
        $latest = is_array($rows[0] ?? null) ? $rows[0] : null;
        if ($latest === null) {
            return null;
        }

        $issues = array_values(array_filter(is_array($latest['issues'] ?? null) ? $latest['issues'] : [], 'is_array'));
        if ($issues !== []) {
            return self::verdict(
                count($issues).' DNS '.(count($issues) === 1 ? 'problem' : 'problems'),
                implode(' ', array_map(static fn(array $issue) => self::issueText($issue), $issues)),
            );
        }

        if ($hasIssue) {
            return null;
        }

        $since = self::timestamp($latest['created_at'] ?? null);

        return self::verdict('Resolving correctly', $since !== null ? 'Records unchanged since '.gmdate('M j, Y', $since) : null);
    }

    /**
     * @param  array<array-key, mixed>  $data
     * @return array{headline: string, details: ?string}|null
     */
    private static function domain(array $data, bool $hasIssue, string $checkSummary): ?array
    {
        $expiresAt = self::timestamp($data['expires_at'] ?? null);
        if ($expiresAt === null) {
            return null;
        }

        $details = $expiresAt < time()
            ? 'Expired on '.gmdate('M j, Y', $expiresAt)
            : 'Expires in '.Html::timeDiff(time(), $expiresAt).', on '.gmdate('M j, Y', $expiresAt);

        if ($hasIssue) {
            $fallback = $expiresAt < time() ? 'Domain expired' : 'Expires in '.(int) floor(($expiresAt - time()) / 86400).' days';

            return self::verdict(self::shortLabel($checkSummary, $fallback), $details);
        }

        return self::verdict('Registered', $details);
    }

    /**
     * @param  array<array-key, mixed>  $rows  blocklist history items, newest first
     * @return array{headline: string, details: ?string}|null
     */
    private static function dnsBlocklist(array $rows, bool $hasIssue): ?array
    {
        $latest = is_array($rows[0] ?? null) ? $rows[0] : null;
        if ($latest === null) {
            return null;
        }

        $results = array_values(array_filter(is_array($latest['blocklist_results'] ?? null) ? $latest['blocklist_results'] : [], 'is_array'));
        $listed = array_values(array_filter($results, static fn(array $result) => ! empty($result['listed'])));

        if ($listed !== []) {
            $providers = array_values(array_unique(array_map(static fn(array $result) => (string) ($result['provider'] ?? ''), $listed)));
            $entries = array_values(array_unique(array_map(
                static fn(array $result) => $result['provider'].(empty($result['query_target']) ? '' : ' ('.$result['query_target'].')'),
                $listed,
            )));

            return self::verdict('Listed on '.self::plural(count($providers), 'blocklist'), implode(', ', $entries));
        }

        if ($hasIssue) {
            return null;
        }

        $providers = count(array_unique(array_map(static fn(array $result) => (string) ($result['provider'] ?? ''), $results)));
        $targets = array_values(array_unique(array_filter(array_merge(
            [(string) ($latest['checked_domain'] ?? '')],
            array_map('strval', is_array($latest['resolved_ips'] ?? null) ? $latest['resolved_ips'] : []),
        ))));
        $details = 'Checked '.self::plural($providers, 'blocklist').($targets !== [] ? ' for '.self::sentence($targets) : '');

        $timedOut = count(array_unique(array_map(
            static fn(array $result) => (string) ($result['provider'] ?? ''),
            array_filter($results, static fn(array $result) => ! empty($result['timed_out'])),
        )));
        if ($timedOut > 0) {
            $details .= '. '.self::plural($timedOut, 'blocklist').' did not answer';
        }

        return self::verdict('Not listed', $details);
    }

    /**
     * @param  array<array-key, mixed>  $rows  port scans, newest first
     * @return array{headline: string, details: ?string}|null
     */
    private static function ports(array $rows, bool $hasIssue): ?array
    {
        $latest = is_array($rows[0] ?? null) ? $rows[0] : null;
        if ($latest === null) {
            return null;
        }

        $issues = array_values(array_filter(is_array($latest['issues'] ?? null) ? $latest['issues'] : [], 'is_array'));
        if ($issues !== []) {
            return self::verdict(
                count($issues) === 1 ? 'Unexpected port change' : count($issues).' port changes',
                implode('. ', array_map(static fn(array $issue) => self::issueText($issue), $issues)),
            );
        }

        if ($hasIssue) {
            return null;
        }

        $open = array_map('intval', is_array($latest['open_ports'] ?? null) ? $latest['open_ports'] : []);
        if ($open === []) {
            return self::verdict('No open ports');
        }

        return self::verdict('As expected', 'Open: '.implode(', ', array_map(static fn(int $port) => self::formatPort($port), $open)));
    }

    /**
     * "Expires in 2 months, on Feb 28, 2027", or "Expired 3 days ago".
     */
    private static function expiry(int $expiresAt): string
    {
        $now = time();
        if ($expiresAt < $now) {
            return 'Expired '.Html::timeDiff($expiresAt, $now).' ago';
        }

        return 'Expires in '.Html::timeDiff($now, $expiresAt).', on '.gmdate('M j, Y', $expiresAt);
    }

    private static function ago(int $timestamp): string
    {
        $now = time();

        return Html::timeDiff(min($timestamp, $now), $now).' ago';
    }

    /**
     * Oh Dear's own summary as a verdict when it is short enough to read as one.
     */
    private static function shortLabel(string $label, string $fallback): string
    {
        $label = trim($label);

        return $label !== '' && mb_strlen($label) <= 30 && ! in_array(strtolower($label), ['pending', 'warning', 'failed'], true) ? $label : $fallback;
    }

    /**
     * "a, b and c".
     *
     * @param  list<string>  $items
     */
    private static function sentence(array $items): string
    {
        if (count($items) < 2) {
            return implode('', $items);
        }

        return implode(', ', array_slice($items, 0, -1)).' and '.end($items);
    }

    /**
     * A timestamp from the API's dates, which are ISO 8601 or "Y-m-d H:i:s" in UTC.
     */
    public static function timestamp(mixed $value): ?int
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        $timestamp = strtotime(preg_match('/[zZ]|[+-]\d{2}:?\d{2}$/', $value) === 1 ? $value : $value.' UTC');

        return $timestamp === false ? null : $timestamp;
    }

    /**
     * @return array{headline: string, details: ?string, message: null}
     */
    private static function verdict(string $headline, ?string $details = null): array
    {
        return ['headline' => $headline, 'details' => $details, 'message' => null];
    }

    /**
     * @return array{headline: null, details: null, message: string}
     */
    private static function message(string $message): array
    {
        return ['headline' => null, 'details' => null, 'message' => $message];
    }

    private static function plural(int $count, string $noun): string
    {
        return $count.' '.$noun.($count === 1 ? '' : 's');
    }

    /**
     * Thousands separated by a space, like the app: "3 197".
     */
    private static function number(float|int $value): string
    {
        return number_format((float) $value, 0, '.', ' ');
    }

    private static function path(string $url): string
    {
        $path = parse_url($url, PHP_URL_PATH);
        $query = parse_url($url, PHP_URL_QUERY);

        if (! is_string($path) || $path === '') {
            return $url;
        }

        return $query ? $path.'?'.$query : $path;
    }
}
