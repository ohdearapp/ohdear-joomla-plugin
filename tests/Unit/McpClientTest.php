<?php

use OhDear\Component\OhDear\Administrator\McpClient;
use OhDear\Component\OhDear\Administrator\OverviewRows;

beforeEach(function () {
    $this->responses = [];
    $this->calls = [];

    $this->client = new McpClient('token', 'https://ohdear.test/mcp', new FakeHttp(function (string $url, string $body) {
        $payload = json_decode($body, true);
        $this->calls[] = ['url' => $url, 'tool' => $payload['params']['name'], 'arguments' => $payload['params']['arguments']];
        $response = array_shift($this->responses);

        return ['status' => $response['response']['code'], 'body' => $response['body'], 'error' => null];
    }));
});

function toolResult(array $structured, bool $withStructuredContent = true): array
{
    $result = [
        'content' => [['type' => 'text', 'text' => json_encode($structured)]],
        'isError' => false,
    ];
    if ($withStructuredContent) {
        $result['structuredContent'] = $structured;
    }

    return ['response' => ['code' => 200], 'body' => json_encode(['jsonrpc' => '2.0', 'id' => 1, 'result' => $result])];
}

test('monitors/{id} merges checks onto the monitor like the REST API', function () {
    $this->responses = [toolResult([
        'monitor' => ['id' => 5, 'url' => 'https://example.com', 'label' => 'Example'],
        'checks' => [['id' => 11, 'type' => 'broken_links', 'enabled' => true, 'latest_run_result' => 'succeeded']],
        'view_url' => 'https://ohdear.test/monitors/5',
    ])];

    $result = $this->client->get('monitors/5');

    expect($this->calls[0])->toMatchArray(['tool' => 'get_monitor', 'arguments' => ['monitor_id' => 5]]);
    expect($result['error'])->toBeNull();
    expect($result['data']['id'])->toBe(5);
    expect($result['data']['checks'][0]['type'])->toBe('broken_links');
});

test('broken-links/{id} returns rows under data and the run time under meta', function () {
    $this->responses = [toolResult([
        'broken_links_count' => 1,
        'broken_links' => [['crawled_url' => 'https://example.com/404', 'status_code' => 404]],
        'latest_run' => ['id' => 3, 'created_at' => '2026-12-01T10:00:00Z', 'status' => 'failed'],
    ])];

    $result = $this->client->get('broken-links/5');

    expect($this->calls[0]['tool'])->toBe('get_broken_links');
    expect($result['data']['data'])->toHaveCount(1);
    expect($result['data']['meta']['run_ended_at'])->toBe('2026-12-01T10:00:00Z');
});

test('falls back to the text content when there is no structuredContent', function () {
    $this->responses = [toolResult(['entries' => [['element_name' => 'img']], 'total_count' => 1, 'run' => ['created_at' => 'x']], false)];

    $result = $this->client->get('mixed-content/5');

    expect($this->calls[0]['arguments'])->toBe(['monitor_id' => 5, 'limit' => 1000]);
    expect($result['data']['data'][0]['element_name'])->toBe('img');
});

test('lighthouse latest flattens metrics onto the report', function () {
    $this->responses = [toolResult([
        'latest_report' => [
            'performance_score' => 91,
            'metrics' => ['speed_index_in_ms' => 1200],
        ],
    ])];

    $result = $this->client->get('monitors/5/lighthouse-reports/latest');

    expect($result['data'])->toMatchArray(['performance_score' => 91, 'speed_index_in_ms' => 1200]);
    expect($result['data'])->not->toHaveKey('metrics');
});

test('lighthouse latest without reports is a 404 error', function () {
    $this->responses = [toolResult(['reports_count' => 0, 'reports' => [], 'message' => 'No Lighthouse reports available for this monitor.'])];

    $result = $this->client->get('monitors/5/lighthouse-reports/latest');

    expect($result['data'])->toBeNull();
    expect($result['error']['status'])->toBe(404);
});

test('application health and crawled url summary map to REST shapes', function () {
    $this->responses = [
        toolResult(['application_health_checks' => [['name' => 'Database', 'status' => 'ok']]]),
        toolResult(['total_count' => 120, 'internal_count' => 100, 'external_count' => 20]),
    ];

    expect($this->client->get('monitors/5/application-health-checks')['data']['data'][0]['name'])->toBe('Database');
    expect($this->client->get('crawled-urls/5/summary')['data']['data']['total'])->toBe(120);
    expect(array_column($this->calls, 'tool'))->toBe(['get_application_health', 'get_crawled_urls']);
});

test('whitelisting a broken link calls the MCP tool with the url', function () {
    $this->responses = [toolResult(['success' => true, 'whitelisted_url' => 'https://example.com/x'])];

    $result = $this->client->post('monitors/5/add-to-broken-links-whitelist', ['whitelistUrl' => 'https://example.com/x']);

    expect($result['error'])->toBeNull();
    expect($this->calls[0])->toMatchArray([
        'tool' => 'add_to_broken_links_whitelist',
        'arguments' => ['monitor_id' => 5, 'url' => 'https://example.com/x'],
    ]);
});

test('request-run looks up the check type before calling request_check_run', function () {
    $this->responses = [
        toolResult(['monitor' => ['id' => 5], 'checks' => [['id' => 11, 'type' => 'mixed_content'], ['id' => 12, 'type' => 'lighthouse']]]),
        toolResult(['success' => true]),
    ];

    $result = $this->client->post('checks/12/request-run', ['monitor_id' => 5]);

    expect($result['error'])->toBeNull();
    expect($this->calls[1])->toMatchArray([
        'tool' => 'request_check_run',
        'arguments' => ['monitor_id' => 5, 'check_type' => 'lighthouse'],
    ]);
});

test('enabling a check calls set_check_enabled with the monitor and check type', function () {
    $this->responses = [toolResult(['success' => true])];

    $result = $this->client->post('checks/12/enable', ['monitor_id' => 5, 'check_type' => 'lighthouse']);

    expect($result['error'])->toBeNull();
    expect($this->calls[0])->toMatchArray([
        'tool' => 'set_check_enabled',
        'arguments' => ['monitor_id' => 5, 'check_type' => 'lighthouse', 'enabled' => true],
    ]);
});

test('disabling a check calls set_check_enabled with enabled false', function () {
    $this->responses = [toolResult(['success' => true])];

    $result = $this->client->post('checks/12/disable', ['monitor_id' => 5, 'check_type' => 'mixed_content']);

    expect($result['error'])->toBeNull();
    expect($this->calls[0])->toMatchArray([
        'tool' => 'set_check_enabled',
        'arguments' => ['monitor_id' => 5, 'check_type' => 'mixed_content', 'enabled' => false],
    ]);
});

test('a tool error is returned as an error with its message', function () {
    $this->responses = [[
        'response' => ['code' => 200],
        'body' => json_encode(['jsonrpc' => '2.0', 'id' => 1, 'result' => [
            'content' => [['type' => 'text', 'text' => 'Monitor not found or not accessible.']],
            'isError' => true,
        ]]),
    ]];

    $result = $this->client->get('monitors/5');

    expect($result['data'])->toBeNull();
    expect($result['error'])->toMatchArray(['type' => 'tool_error', 'body' => 'Monitor not found or not accessible.']);
});

test('a refused run is reported as rate_limited with the minutes Oh Dear makes you wait', function () {
    $this->responses = [
        toolResult(['monitor' => ['id' => 5], 'checks' => [['id' => 12, 'type' => 'broken_links']]]),
        [
            'response' => ['code' => 200],
            'body' => json_encode(['jsonrpc' => '2.0', 'id' => 1, 'result' => [
                'content' => [['type' => 'text', 'text' => 'You can only request a run for this check every 60 minutes.']],
                'isError' => true,
            ]]),
        ],
    ];

    $result = $this->client->post('checks/12/request-run', ['monitor_id' => 5]);

    expect($result['error'])->toMatchArray(['type' => 'rate_limited', 'status' => 429, 'minutes' => 60]);
});

test('a write tool hidden from a read-only connection is reported as missing_scope', function () {
    $this->responses = [[
        'response' => ['code' => 200],
        'body' => json_encode(['jsonrpc' => '2.0', 'id' => 1, 'error' => ['code' => -32602, 'message' => 'Tool [add_to_broken_links_whitelist] not found.']]),
    ]];

    $result = $this->client->post('monitors/5/add-to-broken-links-whitelist', ['whitelistUrl' => 'https://example.com/x']);

    expect($result['error'])->toMatchArray(['type' => 'missing_scope', 'status' => 403]);
});

test('a write refused for the account\'s team role is reported as no_permission', function () {
    $this->responses = [[
        'response' => ['code' => 200],
        'body' => json_encode(['jsonrpc' => '2.0', 'id' => 1, 'result' => [
            'content' => [['type' => 'text', 'text' => 'Monitor not found or not accessible.']],
            'isError' => true,
        ]]),
    ]];

    $result = $this->client->post('monitors/5/add-to-broken-links-whitelist', ['whitelistUrl' => 'https://example.com/x']);

    expect($result['error'])->toMatchArray(['type' => 'no_permission', 'status' => 403]);
});

test('a missing read tool stays a generic error', function () {
    $this->responses = [[
        'response' => ['code' => 200],
        'body' => json_encode(['jsonrpc' => '2.0', 'id' => 1, 'error' => ['code' => -32602, 'message' => 'Tool [get_monitor] not found.']]),
    ]];

    expect($this->client->get('monitors/5')['error']['type'])->toBe('bad_response');
});

test('an unauthorized response keeps its status code', function () {
    $this->responses = [['response' => ['code' => 401], 'body' => '{"error":"unauthorized"}']];

    $result = $this->client->get('monitors/5');

    expect($result['error'])->toMatchArray(['type' => 'bad_response', 'status' => 401]);
});

test('a server-sent event response is unwrapped', function () {
    $body = toolResult(['monitors' => [['id' => 1]]])['body'];
    $this->responses = [['response' => ['code' => 200], 'body' => "event: message\ndata: {$body}\n\n"]];

    expect($this->client->listMonitors()['data']['data'][0]['id'])->toBe(1);
});

test('endpoints with no MCP equivalent are reported as unsupported without a request', function () {
    $result = $this->client->get('me');

    expect($result['error']['type'])->toBe('unsupported');
    expect($this->calls)->toBe([]);
});

test('downtime passes the start of the window to list_downtime_periods', function () {
    $this->responses = [toolResult(['downtime_periods' => [['id' => 1, 'started_at' => '2026-12-01 10:00:00', 'ended_at' => null]]])];

    $result = $this->client->get('monitors/5/downtime?filter[started_at]=20261104000000&filter[ended_at]=20261204000000');

    expect($this->calls[0])->toMatchArray([
        'tool' => 'list_downtime_periods',
        'arguments' => ['monitor_id' => 5, 'limit' => 500, 'started_after' => '2026-11-04T00:00:00Z'],
    ]);
    expect($result['data']['data'][0]['id'])->toBe(1);
});

test('certificate health maps to the API shape, and no certificate reads as no data', function () {
    $this->responses = [
        toolResult(['check' => ['latest_run_ended_at' => '2026-12-04T10:00:00Z'], 'certificate' => ['issuer' => 'R3', 'valid_from' => '2026-10-01', 'expires_at' => '2027-01-01', 'domain' => 'example.com']]),
        toolResult(['certificate' => null, 'message' => 'No certificate found.']),
    ];

    $result = $this->client->get('certificate-health/5');
    expect($this->calls[0]['tool'])->toBe('get_certificate_health');
    expect($result['data']['certificate_details'])->toMatchArray(['issuer' => 'R3', 'valid_until' => '2027-01-01']);

    $none = $this->client->get('certificate-health/5');
    expect($none['error'])->toMatchArray(['status' => 422, 'body' => 'No certificate found.']);
});

test('certificate health maps the latest check: checks, chain and changes', function () {
    $this->responses = [toolResult([
        'check' => ['latest_run_ended_at' => '2026-12-04T10:00:00Z'],
        'certificate' => [
            'issuer' => 'R3', 'valid_from' => '2026-10-01', 'expires_at' => '2027-01-01', 'domain' => 'lencr.org',
            'covered_domains' => ['lencr.org', 'www.lencr.org', 42], 'lifetime_in_days' => 89, 'retrieved_from' => '35.156.224.161:443',
        ],
        'latest_check' => [
            'run_id' => 7,
            'ended_at' => '2026-12-05T10:00:00Z',
            'latest_run_errored' => false,
            'could_download_certificate' => true,
            'checks' => [
                ['type' => 'expiresSoon', 'label' => "Expiry date isn't close", 'passed' => false, 'failure_message' => 'The certificate expires in 5 days.', 'involves_chain' => true],
                ['type' => 'isSelfSigned', 'label' => "Certificate isn't self-signed", 'passed' => true, 'failure_message' => null, 'involves_chain' => true],
                'not a check',
            ],
            'chain' => [
                'verified' => true,
                'certificates' => [
                    ['domain' => 'lencr.org', 'issuer' => 'R3', 'role' => 'leaf', 'expires_at' => '2027-01-01T00:00:00Z', 'is_expired' => false, 'issuer_of_previous' => null],
                    ['domain' => 'R3', 'issuer' => 'ISRG Root X1', 'role' => 'intermediate', 'expires_at' => '2027-09-15T00:00:00Z', 'is_expired' => false, 'issuer_of_previous' => true],
                ],
            ],
            'changes' => [['name' => 'Common name', 'old' => 'ohdearapp.com', 'new' => 'ohdear.app']],
        ],
    ])];

    $data = $this->client->get('certificate-health/5')['data'];

    expect($data['certificate_details'])->toMatchArray([
        'covered_domains' => ['lencr.org', 'www.lencr.org'],
        'lifetime_in_days' => 89,
        'retrieved_from' => '35.156.224.161:443',
    ]);
    expect($data['certificate_checks'])->toHaveCount(2);
    expect($data['certificate_checks'][0])->toBe([
        'type' => 'expiresSoon',
        'label' => "Expiry date isn't close",
        'passed' => false,
        'failure_message' => 'The certificate expires in 5 days.',
        'involves_chain' => true,
    ]);
    expect($data['certificate_chain']['verified'])->toBeTrue();
    expect($data['certificate_chain']['certificates'][1])->toMatchArray(['domain' => 'R3', 'role' => 'intermediate', 'issuer_of_previous' => true]);
    expect($data['certificate_chain']['certificates'][0]['issuer_of_previous'])->toBeNull();
    expect($data['certificate_changes'])->toBe([['name' => 'Common name', 'old' => 'ohdearapp.com', 'new' => 'ohdear.app']]);
    expect($data['run_ended_at'])->toBe('2026-12-05T10:00:00Z');
});

test('certificate health still shows the checks when no certificate could be fetched', function () {
    $this->responses = [toolResult([
        'certificate' => null,
        'message' => 'No certificate has been detected yet for this monitor.',
        'latest_check' => [
            'latest_run_errored' => false,
            'could_download_certificate' => false,
            'checks' => [['type' => 'couldNotDownload', 'label' => 'Certificate could be downloaded', 'passed' => false, 'failure_message' => 'Connection refused.']],
            'chain' => null,
            'changes' => [],
        ],
    ])];

    $result = $this->client->get('certificate-health/5');

    expect($result['error'])->toBeNull();
    expect($result['data']['certificate_details'])->toBe([]);
    expect($result['data']['certificate_chain'])->toBeNull();
    expect($result['data']['could_download_certificate'])->toBeFalse();
    expect($result['data']['certificate_checks'][0]['failure_message'])->toBe('Connection refused.');
});

test('sitemap maps the summary onto the API shape', function () {
    $this->responses = [toolResult([
        'summary' => ['total_urls' => 12, 'total_issues' => 1, 'has_issues' => true, 'check_url' => 'https://example.com/sitemap.xml'],
        'issues' => [['title' => 'Broken URL']],
        'sitemaps' => [['url' => 'https://example.com/sitemap.xml']],
        'latest_run' => ['created_at' => '2026-12-04T10:00:00Z'],
    ])];

    $result = $this->client->get('sitemap/5');

    expect($this->calls[0]['tool'])->toBe('get_sitemaps');
    expect($result['data'])->toMatchArray(['totalUrlCount' => 12, 'hasIssues' => true, 'issues' => [['title' => 'Broken URL']]]);
});

test('cron checks drop the ping url and keep the result', function () {
    $this->responses = [toolResult(['cron_definitions' => [[
        'name' => 'backup', 'ping_url' => 'https://ping.ohdear.app/secret', 'uuid' => 'secret',
        'latest_result' => 'pingFinished', 'human_readable_cron' => 'Every day at 02:00',
    ]]])];

    $result = $this->client->get('monitors/5/cron-checks');

    expect($this->calls[0]['tool'])->toBe('list_cron_checks');
    expect($result['data']['data'][0])->toMatchArray(['name' => 'backup', 'latest_result' => 'pingFinished', 'human_readable_cron_expression' => 'Every day at 02:00']);
    expect($result['data']['data'][0])->not->toHaveKey('ping_url');
});

test('dns history takes the first nameserver records and the findings as issues', function () {
    $this->responses = [toolResult([
        'dns_records' => [['authoritative_nameservers' => ['ns1.example.com', 'ns2.example.com']]],
        'latest_record' => [
            'id' => 7, 'created_at' => '2026-12-04T10:00:00Z', 'has_issues' => true,
            'validation_findings' => [['type' => 'missing_record', 'message' => 'No A record']],
            'dns_records' => [
                'ns1.example.com' => [
                    ['type' => 'A', 'host' => 'example.com', 'value' => 'example.com. 300 IN A 1.2.3.4', 'ttl' => 300, 'record_data' => ['ip' => '1.2.3.4']],
                    ['type' => 'MX', 'host' => 'example.com', 'value' => 'example.com. 300 IN MX 10 mx.example.com.', 'ttl' => 300, 'record_data' => ['priority' => 10, 'target' => 'mx.example.com.']],
                    ['type' => 'SOA', 'host' => 'example.com', 'value' => 'example.com. 300 IN SOA ns1.example.com. admin.example.com. 1 2 3 4 5', 'ttl' => 300, 'record_data' => []],
                ],
                'ns2.example.com' => [['type' => 'A', 'host' => 'example.com', 'value' => '1.2.3.4', 'ttl' => 300]],
            ],
        ],
    ])];

    $item = $this->client->get('monitors/5/dns-history-items')['data']['data'][0];

    expect($this->calls[0]['arguments'])->toBe(['monitor_id' => 5, 'limit' => 1]);
    expect($item['dns_records'])->toHaveCount(3);
    expect(array_map([OverviewRows::class, 'dnsRecordValue'], $item['dns_records']))
        ->toBe(['1.2.3.4', '10 mx.example.com.', 'ns1.example.com. admin.example.com. 1 2 3 4 5']);
    expect($item['authoritative_nameservers'])->toBe(['ns1.example.com', 'ns2.example.com']);
    expect($item['issues'])->toBe([['name' => 'missing_record', 'message' => 'No A record']]);
});

test('domain, ports and blocklist each read one section of get_domain_intel', function (string $path, string $section, bool $isList) {
    $this->responses = [toolResult([$section => ['available' => true, 'data' => ['id' => 3]]])];

    $result = $this->client->get($path);

    expect($this->calls[0])->toMatchArray(['tool' => 'get_domain_intel', 'arguments' => ['monitor_id' => 5, 'sections' => [$section]]]);
    expect($result['data'])->toBe($isList ? ['data' => [['id' => 3]]] : ['id' => 3]);
})->with([
    ['monitors/5/domain', 'registration', false],
    ['monitors/5/ports-history-items', 'ports', true],
    ['monitors/5/dns-blocklist-history-items', 'blocklist', true],
]);

test('a domain intel section that is not available reads as no data', function () {
    $this->responses = [
        toolResult(['registration' => ['available' => false, 'reason' => 'No domain data collected yet.']]),
        toolResult(['ports' => ['available' => false, 'reason' => 'No port scan performed yet.']]),
    ];

    expect($this->client->get('monitors/5/domain')['error'])->toMatchArray(['status' => 422, 'body' => 'No domain data collected yet.']);
    expect($this->client->get('monitors/5/ports-history-items'))->toBe(['data' => ['data' => []], 'error' => null]);
});
