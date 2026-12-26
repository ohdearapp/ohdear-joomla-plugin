<?php

/**
 * @copyright   (C) 2026 Oh Dear
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

namespace OhDear\Component\OhDear\Administrator;

defined('_JEXEC') or exit;

/**
 * Talks to the Oh Dear MCP server with an OAuth access token.
 *
 * OAuth tokens from Oh Dear are only accepted by the MCP endpoint, not by the
 * REST API. This client takes REST style endpoints, calls the matching MCP
 * tool, and reshapes the answer to look like the REST response, so the rest
 * of the extension can speak in the REST API's terms.
 */
class McpClient implements OhDearClient
{
    /** The scope a connection needs for the extension's write actions. */
    public const WRITE_SCOPE = 'mcp:write';

    /** Tools the extension calls that need WRITE_SCOPE. */
    private const WRITE_TOOLS = ['add_to_broken_links_whitelist', 'request_check_run'];

    private string $endpoint;

    private Http $http;

    private int $requestId = 0;

    public function __construct(
        private string $accessToken,
        string $endpoint = '',
        ?Http $http = null,
    ) {
        $this->endpoint = $endpoint ?: OhDearUrls::mcpEndpoint();
        $this->http = $http ?? new Http();
    }

    /**
     * @return array{data: ?array<string, mixed>, error: ?array<string, mixed>}
     */
    public function get(string $endpoint, int $timeout = 15): array
    {
        $path = trim($endpoint, '/');

        if (preg_match('#^monitors/(\d+)$#', $path, $m)) {
            return $this->getMonitor((int) $m[1], $timeout);
        }

        if (preg_match('#^broken-links/(\d+)$#', $path, $m)) {
            return $this->getBrokenLinks((int) $m[1], $timeout);
        }

        if (preg_match('#^mixed-content/(\d+)$#', $path, $m)) {
            return $this->getMixedContent((int) $m[1], $timeout);
        }

        if (preg_match('#^monitors/(\d+)/lighthouse-reports/latest$#', $path, $m)) {
            return $this->getLatestLighthouseReport((int) $m[1], $timeout);
        }

        if (preg_match('#^monitors/(\d+)/application-health-checks$#', $path, $m)) {
            return $this->getApplicationHealthChecks((int) $m[1], $timeout);
        }

        if (preg_match('#^crawled-urls/(\d+)/summary$#', $path, $m)) {
            return $this->getCrawledUrlsSummary((int) $m[1], $timeout);
        }

        if (preg_match('#^monitors/(\d+)/downtime(?:\?(.*))?$#', $path, $m)) {
            return $this->getDowntime((int) $m[1], $m[2] ?? '', $timeout);
        }

        if (preg_match('#^certificate-health/(\d+)$#', $path, $m)) {
            return $this->getCertificateHealth((int) $m[1], $timeout);
        }

        if (preg_match('#^sitemap/(\d+)$#', $path, $m)) {
            return $this->getSitemap((int) $m[1], $timeout);
        }

        if (preg_match('#^monitors/(\d+)/cron-checks$#', $path, $m)) {
            return $this->getCronChecks((int) $m[1], $timeout);
        }

        if (preg_match('#^monitors/(\d+)/dns-history-items$#', $path, $m)) {
            return $this->getDnsHistory((int) $m[1], $timeout);
        }

        if (preg_match('#^monitors/(\d+)/domain$#', $path, $m)) {
            return $this->getDomainIntelSection((int) $m[1], 'registration', $timeout);
        }

        if (preg_match('#^monitors/(\d+)/ports-history-items$#', $path, $m)) {
            return $this->getDomainIntelSection((int) $m[1], 'ports', $timeout);
        }

        if (preg_match('#^monitors/(\d+)/dns-blocklist-history-items$#', $path, $m)) {
            return $this->getDomainIntelSection((int) $m[1], 'blocklist', $timeout);
        }

        return self::unsupported($endpoint);
    }

    /**
     * @param  array<string, mixed>  $body
     * @return array{data: ?array<string, mixed>, error: ?array<string, mixed>}
     */
    public function post(string $endpoint, array $body = [], int $timeout = 15): array
    {
        $path = trim($endpoint, '/');

        if (preg_match('#^monitors/(\d+)/add-to-broken-links-whitelist$#', $path, $m)) {
            return $this->callTool('add_to_broken_links_whitelist', [
                'monitor_id' => (int) $m[1],
                'url' => (string) ($body['whitelistUrl'] ?? ''),
            ], $timeout);
        }

        if (preg_match('#^checks/\d+/(enable|disable)$#', $path, $m)) {
            return $this->callTool('set_check_enabled', [
                'monitor_id' => (int) ($body['monitor_id'] ?? 0),
                'check_type' => (string) ($body['check_type'] ?? ''),
                'enabled' => $m[1] === 'enable',
            ], $timeout);
        }

        if (preg_match('#^checks/(\d+)/request-run$#', $path, $m)) {
            return $this->requestRun((int) $m[1], (int) ($body['monitor_id'] ?? 0), $timeout);
        }

        return self::unsupported($endpoint);
    }

    /**
     * List the monitors this connection can see. By default that is every
     * monitor in the team picked on the consent screen; users can limit it to
     * specific monitors afterwards under Connected apps in Oh Dear.
     *
     * @return array{data: ?array<string, mixed>, error: ?array<string, mixed>}
     */
    public function listMonitors(int $timeout = 15): array
    {
        $result = $this->callTool('list_monitors', ['limit' => 100], $timeout);
        if ($result['error'] !== null) {
            return $result;
        }

        $monitors = $result['data']['monitors'] ?? [];

        return ['data' => ['data' => is_array($monitors) ? array_values($monitors) : []], 'error' => null];
    }

    /**
     * get_monitor answers {monitor, checks}; the REST API puts checks on the monitor.
     *
     * @return array{data: ?array<string, mixed>, error: ?array<string, mixed>}
     */
    private function getMonitor(int $monitorId, int $timeout): array
    {
        $result = $this->callTool('get_monitor', ['monitor_id' => $monitorId], $timeout);
        if ($result['error'] !== null) {
            return $result;
        }

        $monitor = is_array($result['data']['monitor'] ?? null) ? $result['data']['monitor'] : [];
        $monitor['checks'] = is_array($result['data']['checks'] ?? null) ? $result['data']['checks'] : [];

        return ['data' => $monitor, 'error' => null];
    }

    /**
     * @return array{data: ?array<string, mixed>, error: ?array<string, mixed>}
     */
    private function getBrokenLinks(int $monitorId, int $timeout): array
    {
        $result = $this->callTool('get_broken_links', ['monitor_id' => $monitorId], $timeout);
        if ($result['error'] !== null) {
            return $result;
        }

        $data = $result['data'];

        return ['data' => [
            'data' => is_array($data['broken_links'] ?? null) ? $data['broken_links'] : [],
            'meta' => [
                'total' => $data['broken_links_count'] ?? null,
                // The tool reports when the run started, the API when it ended.
                'run_ended_at' => $data['latest_run']['created_at'] ?? null,
                'ohdear_url' => $data['view_url'] ?? null,
            ],
        ], 'error' => null];
    }

    /**
     * @return array{data: ?array<string, mixed>, error: ?array<string, mixed>}
     */
    private function getMixedContent(int $monitorId, int $timeout): array
    {
        $result = $this->callTool('get_mixed_content', ['monitor_id' => $monitorId, 'limit' => 1000], $timeout);
        if ($result['error'] !== null) {
            return $result;
        }

        $data = $result['data'];

        return ['data' => [
            'data' => is_array($data['entries'] ?? null) ? $data['entries'] : [],
            'meta' => [
                'total' => $data['total_count'] ?? null,
                'run_ended_at' => $data['run']['created_at'] ?? null,
                'ohdear_url' => $data['view_url'] ?? null,
            ],
        ], 'error' => null];
    }

    /**
     * The tool nests timings under `metrics`; the API has them on the report.
     *
     * @return array{data: ?array<string, mixed>, error: ?array<string, mixed>}
     */
    private function getLatestLighthouseReport(int $monitorId, int $timeout): array
    {
        $result = $this->callTool('get_lighthouse_reports', ['monitor_id' => $monitorId, 'limit' => 1], $timeout);
        if ($result['error'] !== null) {
            return $result;
        }

        $report = $result['data']['latest_report'] ?? null;
        if (! is_array($report)) {
            return [
                'data' => null,
                'error' => [
                    'type' => 'bad_response',
                    'status' => 404,
                    'body' => (string) ($result['data']['message'] ?? 'No Lighthouse reports available for this monitor.'),
                ],
            ];
        }

        $metrics = is_array($report['metrics'] ?? null) ? $report['metrics'] : [];
        unset($report['metrics']);

        return ['data' => $report + $metrics, 'error' => null];
    }

    /**
     * @return array{data: ?array<string, mixed>, error: ?array<string, mixed>}
     */
    private function getApplicationHealthChecks(int $monitorId, int $timeout): array
    {
        $result = $this->callTool('get_application_health', ['monitor_id' => $monitorId], $timeout);
        if ($result['error'] !== null) {
            return $result;
        }

        $checks = $result['data']['application_health_checks'] ?? [];

        return ['data' => ['data' => is_array($checks) ? $checks : []], 'error' => null];
    }

    /**
     * Downtime periods in the window the API's filter[started_at] asks for (YmdHis, UTC).
     *
     * @return array{data: ?array<string, mixed>, error: ?array<string, mixed>}
     */
    private function getDowntime(int $monitorId, string $query, int $timeout): array
    {
        parse_str($query, $params);
        $startedAt = is_array($params['filter'] ?? null) ? (string) ($params['filter']['started_at'] ?? '') : '';

        $arguments = ['monitor_id' => $monitorId, 'limit' => 500];
        if (preg_match('/^\d{14}$/', $startedAt)) {
            $date = \DateTimeImmutable::createFromFormat('YmdHis', $startedAt, new \DateTimeZone('UTC'));
            if ($date !== false) {
                $arguments['started_after'] = $date->format('Y-m-d\TH:i:s\Z');
            }
        }

        $result = $this->callTool('list_downtime_periods', $arguments, $timeout);
        if ($result['error'] !== null) {
            return $result;
        }

        $periods = $result['data']['downtime_periods'] ?? [];

        return ['data' => ['data' => is_array($periods) ? array_values($periods) : []], 'error' => null];
    }

    /**
     * @return array{data: ?array<string, mixed>, error: ?array<string, mixed>}
     */
    private function getCertificateHealth(int $monitorId, int $timeout): array
    {
        $result = $this->callTool('get_certificate_health', ['monitor_id' => $monitorId], $timeout);
        if ($result['error'] !== null) {
            return $result;
        }

        $certificate = $result['data']['certificate'] ?? null;
        $latestCheck = $result['data']['latest_check'] ?? null;
        $latestCheck = is_array($latestCheck) ? $latestCheck : null;
        // A completed run can report why no certificate could be fetched, so only both missing means nothing to show.
        if (! is_array($certificate) && $latestCheck === null) {
            return self::noData((string) ($result['data']['message'] ?? 'This site does not have a certificate.'));
        }

        $chain = is_array($latestCheck['chain'] ?? null) ? $latestCheck['chain'] : null;

        return ['data' => [
            'certificate_details' => is_array($certificate) ? [
                'issuer' => $certificate['issuer'] ?? null,
                'valid_from' => $certificate['valid_from'] ?? null,
                'valid_until' => $certificate['expires_at'] ?? null,
                'domain' => $certificate['domain'] ?? null,
                'covered_domains' => self::stringList($certificate['covered_domains'] ?? []),
                'signature_algorithm' => $certificate['signature_algorithm'] ?? null,
                'is_self_signed' => $certificate['is_self_signed'] ?? null,
                'lifetime_in_days' => is_numeric($certificate['lifetime_in_days'] ?? null) ? (int) $certificate['lifetime_in_days'] : null,
                'retrieved_from' => is_string($certificate['retrieved_from'] ?? null) ? $certificate['retrieved_from'] : null,
            ] : [],
            'certificate_checks' => array_values(array_map(
                static fn(array $check) => [
                    'type' => (string) ($check['type'] ?? ''),
                    'label' => (string) ($check['label'] ?? $check['type'] ?? ''),
                    'passed' => (bool) ($check['passed'] ?? false),
                    'failure_message' => is_string($check['failure_message'] ?? null) ? $check['failure_message'] : null,
                    'involves_chain' => (bool) ($check['involves_chain'] ?? false),
                ],
                array_filter(is_array($latestCheck['checks'] ?? null) ? $latestCheck['checks'] : [], 'is_array'),
            )),
            'certificate_chain' => $chain === null ? null : [
                'verified' => (bool) ($chain['verified'] ?? false),
                'certificates' => array_values(array_map(
                    static fn(array $chainCertificate) => [
                        'domain' => (string) ($chainCertificate['domain'] ?? ''),
                        'issuer' => (string) ($chainCertificate['issuer'] ?? ''),
                        'role' => is_string($chainCertificate['role'] ?? null) ? $chainCertificate['role'] : null,
                        'expires_at' => $chainCertificate['expires_at'] ?? null,
                        'is_expired' => (bool) ($chainCertificate['is_expired'] ?? false),
                        'issuer_of_previous' => isset($chainCertificate['issuer_of_previous']) ? (bool) $chainCertificate['issuer_of_previous'] : null,
                    ],
                    array_filter(is_array($chain['certificates'] ?? null) ? $chain['certificates'] : [], 'is_array'),
                )),
            ],
            'certificate_changes' => array_values(array_map(
                static fn(array $change) => [
                    'name' => (string) ($change['name'] ?? ''),
                    'old' => is_scalar($change['old'] ?? null) ? (string) $change['old'] : '',
                    'new' => is_scalar($change['new'] ?? null) ? (string) $change['new'] : '',
                ],
                array_filter(is_array($latestCheck['changes'] ?? null) ? $latestCheck['changes'] : [], 'is_array'),
            )),
            'latest_run_errored' => (bool) ($latestCheck['latest_run_errored'] ?? false),
            'could_download_certificate' => (bool) ($latestCheck['could_download_certificate'] ?? is_array($certificate)),
            'run_ended_at' => $latestCheck['ended_at'] ?? $result['data']['check']['latest_run_ended_at'] ?? null,
        ], 'error' => null];
    }

    /**
     * @return list<string>
     */
    private static function stringList(mixed $values): array
    {
        return is_array($values) ? array_values(array_filter($values, 'is_string')) : [];
    }

    /**
     * @return array{data: ?array<string, mixed>, error: ?array<string, mixed>}
     */
    private function getSitemap(int $monitorId, int $timeout): array
    {
        $result = $this->callTool('get_sitemaps', ['monitor_id' => $monitorId], $timeout);
        if ($result['error'] !== null) {
            return $result;
        }

        $data = $result['data'];
        $summary = $data['summary'] ?? null;
        if (! is_array($summary)) {
            return self::noData((string) ($data['message'] ?? 'This site does not have a sitemap.'));
        }

        return ['data' => [
            'checkUrl' => $summary['check_url'] ?? null,
            'totalIssuesCount' => $summary['total_issues'] ?? 0,
            'totalUrlCount' => $summary['total_urls'] ?? 0,
            'hasIssues' => $summary['has_issues'] ?? false,
            'issues' => is_array($data['issues'] ?? null) ? $data['issues'] : [],
            'sitemapIndexes' => is_array($data['sitemap_indexes'] ?? null) ? $data['sitemap_indexes'] : [],
            'sitemaps' => is_array($data['sitemaps'] ?? null) ? $data['sitemaps'] : [],
            'run_ended_at' => $data['latest_run']['created_at'] ?? null,
        ], 'error' => null];
    }

    /**
     * Scheduled tasks, without their ping URLs: the extension only shows how each task is doing.
     *
     * @return array{data: ?array<string, mixed>, error: ?array<string, mixed>}
     */
    private function getCronChecks(int $monitorId, int $timeout): array
    {
        $result = $this->callTool('list_cron_checks', ['monitor_id' => $monitorId], $timeout);
        if ($result['error'] !== null) {
            return $result;
        }

        $tasks = array_map(static fn(array $task) => [
            'name' => $task['name'] ?? '',
            'type' => $task['type'] ?? null,
            'description' => $task['description'] ?? null,
            'frequency_in_minutes' => $task['frequency_in_minutes'] ?? null,
            'grace_time_in_minutes' => $task['grace_time_in_minutes'] ?? null,
            'cron_expression' => $task['cron_expression'] ?? null,
            'human_readable_cron_expression' => $task['human_readable_cron'] ?? ($task['human_readable_frequency'] ?? ''),
            'server_timezone' => $task['server_timezone'] ?? null,
            'latest_result' => $task['latest_result'] ?? '',
            'latest_result_label' => $task['latest_result_label'] ?? '',
            'latest_ping_at' => $task['latest_ping_at'] ?? '',
        ], array_values(array_filter(is_array($result['data']['cron_definitions'] ?? null) ? $result['data']['cron_definitions'] : [], 'is_array')));

        return ['data' => ['data' => $tasks], 'error' => null];
    }

    /**
     * The latest DNS lookup, shaped like the API's history items: records of the first nameserver, and the
     * validation findings as issues.
     *
     * @return array{data: ?array<string, mixed>, error: ?array<string, mixed>}
     */
    private function getDnsHistory(int $monitorId, int $timeout): array
    {
        $result = $this->callTool('get_dns_records', ['monitor_id' => $monitorId, 'limit' => 1], $timeout);
        if ($result['error'] !== null) {
            return $result;
        }

        $latest = $result['data']['latest_record'] ?? null;
        if (! is_array($latest)) {
            return ['data' => ['data' => []], 'error' => null];
        }

        $recordsByNameserver = is_array($latest['dns_records'] ?? null) ? $latest['dns_records'] : [];
        $records = [];
        foreach ($recordsByNameserver as $nameserverRecords) {
            foreach (is_array($nameserverRecords) ? $nameserverRecords : [] as $record) {
                if (is_array($record)) {
                    $records[] = self::dnsRecord($record);
                }
            }
            break;
        }

        $issues = array_map(
            static fn(array $finding) => ['name' => (string) ($finding['type'] ?? 'issue'), 'message' => (string) ($finding['message'] ?? '')],
            array_values(array_filter(is_array($latest['validation_findings'] ?? null) ? $latest['validation_findings'] : [], 'is_array')),
        );
        if ($issues === [] && ! empty($latest['has_issues'])) {
            $issues[] = ['name' => 'issue', 'message' => 'Oh Dear found a problem with the DNS records.'];
        }

        $nameservers = $result['data']['dns_records'][0]['authoritative_nameservers'] ?? array_keys($recordsByNameserver);

        return ['data' => ['data' => [[
            'id' => $latest['id'] ?? null,
            'authoritative_nameservers' => is_array($nameservers) ? $nameservers : [],
            'dns_records' => $records,
            'issues' => $issues,
            'created_at' => $latest['created_at'] ?? null,
        ]]], 'error' => null];
    }

    /**
     * A record like the API gives it: the parts per type (ip, target, txt…) rather than the whole zone-file line
     * the tool puts in 'value'. Types the tool has no parts for keep the line, without its host, TTL, class and type.
     *
     * @param  array<string, mixed>  $record
     * @return array<string, mixed>
     */
    private static function dnsRecord(array $record): array
    {
        $type = (string) ($record['type'] ?? '');
        $parts = is_array($record['record_data'] ?? null) ? $record['record_data'] : [];
        $result = [
            'host' => $record['host'] ?? '',
            'ttl' => $record['ttl'] ?? null,
            'class' => $record['class'] ?? null,
            'type' => $type,
        ];

        $value = match ($type) {
            'A' => ['ip' => $parts['ip'] ?? null],
            'AAAA' => ['ipv6' => $parts['ipv6'] ?? null],
            'CNAME', 'NS' => ['target' => $parts['target'] ?? $parts['nameserver'] ?? null],
            'MX' => ['pri' => $parts['priority'] ?? null, 'target' => $parts['target'] ?? null],
            'TXT' => ['txt' => $parts['text'] ?? null],
            'CAA' => ['value' => trim(($parts['flag'] ?? '').' '.($parts['tag'] ?? '').' '.($parts['value'] ?? ''))],
            default => [],
        };
        $value = array_filter($value, static fn($part) => $part !== null && $part !== '');

        if ($value === []) {
            $line = (string) ($record['value'] ?? '');
            $value = ['value' => trim((string) preg_replace('/^\S+\s+\d+\s+\S+\s+'.preg_quote($type, '/').'\s+/', '', $line))];
        }

        return $result + $value;
    }

    /**
     * Domain registration, the latest port scan and the latest blocklist lookup all come from get_domain_intel,
     * one section at a time. Registration is a single resource in the API; the other two are history lists.
     *
     * @return array{data: ?array<string, mixed>, error: ?array<string, mixed>}
     */
    private function getDomainIntelSection(int $monitorId, string $section, int $timeout): array
    {
        $result = $this->callTool('get_domain_intel', ['monitor_id' => $monitorId, 'sections' => [$section]], $timeout);
        if ($result['error'] !== null) {
            return $result;
        }

        $payload = $result['data'][$section] ?? null;
        $available = is_array($payload) && ! empty($payload['available']) && is_array($payload['data'] ?? null);

        if ($section === 'registration') {
            return $available
                ? ['data' => $payload['data'], 'error' => null]
                : self::noData((string) ($payload['reason'] ?? 'We don\'t have domain data yet.'));
        }

        return ['data' => ['data' => $available ? [$payload['data']] : []], 'error' => null];
    }

    /**
     * The API answers 422 when a check has no data yet; the tools say so in a message. Both read as "nothing yet".
     *
     * @return array{data: null, error: array<string, mixed>}
     */
    private static function noData(string $message): array
    {
        return ['data' => null, 'error' => ['type' => 'no_data', 'status' => 422, 'body' => $message]];
    }

    /**
     * @return array{data: ?array<string, mixed>, error: ?array<string, mixed>}
     */
    private function getCrawledUrlsSummary(int $monitorId, int $timeout): array
    {
        $result = $this->callTool('get_crawled_urls', ['monitor_id' => $monitorId], $timeout);
        if ($result['error'] !== null) {
            return $result;
        }

        $data = $result['data'];

        return ['data' => ['data' => [
            'total' => $data['total_count'] ?? null,
            'internal' => $data['internal_count'] ?? null,
            'external' => $data['external_count'] ?? null,
        ]], 'error' => null];
    }

    /**
     * The REST API requests a run by check ID; the tool wants the monitor and
     * the check type, so look the check up on the monitor first.
     *
     * @return array{data: ?array<string, mixed>, error: ?array<string, mixed>}
     */
    private function requestRun(int $checkId, int $monitorId, int $timeout): array
    {
        if ($monitorId <= 0) {
            return self::unsupported('checks/'.$checkId.'/request-run without monitor_id');
        }

        $monitor = $this->getMonitor($monitorId, $timeout);
        if ($monitor['error'] !== null) {
            return $monitor;
        }

        $checkType = null;
        foreach ($monitor['data']['checks'] ?? [] as $check) {
            if ((int) ($check['id'] ?? 0) === $checkId) {
                $checkType = (string) ($check['type'] ?? '');
                break;
            }
        }

        if (! $checkType) {
            return [
                'data' => null,
                'error' => ['type' => 'bad_response', 'status' => 404, 'body' => 'Check not found on monitor.'],
            ];
        }

        return $this->callTool('request_check_run', [
            'monitor_id' => $monitorId,
            'check_type' => $checkType,
        ], $timeout);
    }

    /**
     * Call an MCP tool and return its structured result.
     *
     * @param  array<string, mixed>  $arguments
     * @return array{data: ?array<string, mixed>, error: ?array<string, mixed>}
     */
    public function callTool(string $name, array $arguments, int $timeout = 15): array
    {
        $response = $this->http->post(
            $this->endpoint,
            (string) json_encode([
                'jsonrpc' => '2.0',
                'id' => ++$this->requestId,
                'method' => 'tools/call',
                'params' => [
                    'name' => $name,
                    'arguments' => (object) $arguments,
                ],
            ]),
            [
                'Authorization' => 'Bearer '.$this->accessToken,
                'Accept' => 'application/json, text/event-stream',
                'Content-Type' => 'application/json',
            ],
            $timeout,
        );

        return $this->parseResponse($response, $name);
    }

    /**
     * @param  array{status: int, body: string, error: ?string}  $response
     * @return array{data: ?array<string, mixed>, error: ?array<string, mixed>}
     */
    private function parseResponse(array $response, string $tool): array
    {
        if ($response['error'] !== null) {
            Log::error('MCP request failed ('.$tool.'): '.$response['error']);

            return [
                'data' => null,
                'error' => [
                    'type' => 'request_failed',
                    'message' => $response['error'],
                ],
            ];
        }

        $code = $response['status'];
        $body = $response['body'];
        $message = json_decode(self::unwrapEventStream($body), true);

        if ($code !== 200 || ! is_array($message)) {
            Log::error('Unexpected MCP response ('.$tool.'). Status='.$code.' Body='.substr($body, 0, 500));

            return [
                'data' => null,
                'error' => ['type' => 'bad_response', 'status' => $code, 'body' => $body],
            ];
        }

        if (isset($message['error'])) {
            $errorMessage = (string) ($message['error']['message'] ?? 'Unknown MCP error');
            Log::error('MCP error ('.$tool.'): '.$errorMessage);

            // Oh Dear hides tools a connection has no scope for, so a write
            // tool on a read-only connection answers "Tool [...] not found."
            if (in_array($tool, self::WRITE_TOOLS, true) && str_contains($errorMessage, 'not found')) {
                return [
                    'data' => null,
                    'error' => ['type' => 'missing_scope', 'status' => 403, 'body' => $errorMessage],
                ];
            }

            return [
                'data' => null,
                'error' => ['type' => 'bad_response', 'status' => 400, 'body' => $errorMessage],
            ];
        }

        $result = is_array($message['result'] ?? null) ? $message['result'] : [];
        $text = '';
        foreach ($result['content'] ?? [] as $content) {
            if (($content['type'] ?? '') === 'text') {
                $text .= (string) ($content['text'] ?? '');
            }
        }

        // A tool that could not do what was asked answers with isError and a sentence saying why.
        if (! empty($result['isError'])) {
            Log::error('MCP tool error ('.$tool.'): '.substr($text, 0, 500));

            // Oh Dear refuses a write that the account's team role doesn't allow, such as a guest's, with the same
            // sentence as for an unknown monitor. The connection could read this monitor, so it means no permission.
            if (in_array($tool, self::WRITE_TOOLS, true) && str_contains($text, 'not found or not accessible')) {
                return [
                    'data' => null,
                    'error' => ['type' => 'no_permission', 'status' => 403, 'body' => $text],
                ];
            }

            // Oh Dear allows one requested run per check per interval (1 minute for uptime, an hour for broken links).
            if (preg_match('/request a run for this check every (\d+) minutes?/i', $text, $limit)) {
                return [
                    'data' => null,
                    'error' => ['type' => 'rate_limited', 'status' => 429, 'body' => $text, 'minutes' => (int) $limit[1]],
                ];
            }

            return [
                'data' => null,
                'error' => ['type' => 'tool_error', 'status' => 422, 'body' => $text],
            ];
        }

        $data = $result['structuredContent'] ?? json_decode($text, true);
        if (! is_array($data)) {
            Log::error('MCP tool returned no structured data ('.$tool.'): '.substr($text, 0, 500));

            return [
                'data' => null,
                'error' => ['type' => 'bad_response', 'status' => $code, 'body' => $text],
            ];
        }

        return ['data' => $data, 'error' => null];
    }

    /**
     * Servers may answer a POST with a single-event SSE stream instead of JSON.
     */
    private static function unwrapEventStream(string $body): string
    {
        if (! str_starts_with(ltrim($body), 'event:') && ! str_starts_with(ltrim($body), 'data:')) {
            return $body;
        }

        $data = '';
        foreach (preg_split('/\r?\n/', $body) ?: [] as $line) {
            if (str_starts_with($line, 'data:')) {
                $data .= ltrim(substr($line, 5));
            }
        }

        return $data;
    }

    /**
     * @return array{data: null, error: array{type: string, message: string}}
     */
    private static function unsupported(string $endpoint): array
    {
        Log::error('No MCP equivalent for '.$endpoint);

        return [
            'data' => null,
            'error' => ['type' => 'unsupported', 'message' => 'Not available with an OAuth connection: '.$endpoint],
        ];
    }
}
