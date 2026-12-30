<?php

/**
 * @copyright   (C) 2026 Oh Dear
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

namespace OhDear\Component\OhDear\Administrator;

defined('_JEXEC') or exit;

/**
 * Admin dashboard controller for the Oh Dear extension.
 */
final class Dashboard
{
    private array $availableChecks = [];

    private array $checksByType = [];

    /** @var array<string, array<string, mixed>> checks the extension has a tab for that are off on this monitor */
    private array $disabledChecks = [];

    /** @var array{label: string, url: string} */
    private array $monitorSummary = ['label' => '', 'url' => ''];

    private int $monitorId = 0;

    /** @var array<string, mixed>|null */
    private ?array $apiError = null;

    public function __construct(
        private View $view,
        private Settings $settings,
    ) {}

    /**
     * Handles the OAuth callback and the forms on the pages. Each form posts back to the page it is on, with one
     * named button saying what to do.
     */
    public function handleRequest(): void
    {
        if (ViewHelpers::queryKey('ohdear_callback') === '1') {
            (new OAuthHandler($this->settings))->handleCallback();

            return;
        }

        if (! Request::isPost()) {
            return;
        }

        $actions = [
            'ohdear_disconnect' => fn() => $this->handleDisconnect(),
            'ohdear_enable_check' => fn() => $this->handleSetCheckEnabled(true),
            'ohdear_disable_check' => fn() => $this->handleSetCheckEnabled(false),
            'ohdear_request_run' => fn() => $this->handleRequestRun(),
            'ohdear_unlink_link' => fn() => (new BrokenLinkEditor($this->settings))->handleUnlinkLink(),
            'ohdear_edit_link' => fn() => (new BrokenLinkEditor($this->settings))->handleEditLink(),
            'ohdear_ignore_url' => fn() => (new BrokenLinkEditor($this->settings))->handleIgnoreUrl(),
            'ohdear_save_health_endpoint' => fn() => $this->handleSaveHealthEndpointSettings(),
            'ohdear_save_health_checks' => fn() => $this->handleSaveHealthChecksSettings(),
            'ohdear_save_debug' => fn() => $this->handleSaveDebugSettings(),
        ];

        foreach ($actions as $key => $handler) {
            if (Request::has($key)) {
                if (! Request::checkToken()) {
                    Request::deny();
                }

                $handler();

                return;
            }
        }
    }

    public function render(): void
    {
        $step = ViewHelpers::queryKey('step');

        if (! $this->settings->isConnected() || $step !== '') {
            $this->renderOnboarding();

            return;
        }
        $this->renderMainDashboard();
    }

    private function renderOnboarding(): void
    {
        $step = ViewHelpers::queryKey('step');

        if ($step === 'connect') {
            // The site registers with Oh Dear here, the first time someone chooses to connect it, and again if the API URL changed.
            $registrationFailed = ! $this->settings->getClientID() && ! $this->settings->registerOAuthClient();

            $state = bin2hex(random_bytes(16));
            $codeVerifier = bin2hex(random_bytes(32));
            $codeChallenge = rtrim(strtr(base64_encode(hash('sha256', $codeVerifier, true)), '+/', '-_'), '=');

            $session = Request::session();
            $session->set(OAuthHandler::STATE_KEY, $state);
            $session->set(OAuthHandler::VERIFIER_KEY, $codeVerifier);

            $this->view->render('onboarding/connect', [
                'authorizeUrl' => ViewHelpers::buildOAuthUrl(
                    OhDearUrls::appBase(),
                    $state,
                    $this->settings->getClientID(),
                    $codeChallenge
                ),
                'oauthError' => $registrationFailed ? 'client' : null,
            ]);

            return;
        }

        $this->view->render('onboarding/account-check');
    }

    private function renderMainDashboard(): void
    {
        $tab = ViewHelpers::queryKey('tab') ?: 'overview';

        $this->prepareMonitorState();

        $this->view->render('dashboard', [
            'tab' => $tab,
            'dashboard' => $this,
            'apiError' => $this->apiError,
            'header' => [
                'label' => $this->monitorSummary['label'],
                'url' => $this->monitorSummary['url'],
                'statusClass' => ViewHelpers::overallStatusClass($this->checksByType),
                'appUrl' => $this->monitorAppBaseUrl($this->monitorId),
            ],
        ]);
    }

    public function renderTabContent(string $tab): void
    {
        $monitorId = $this->settings->getMonitorId();
        $common = [
            'availableChecks' => $this->availableChecks,
            'checks' => $this->checksByType,
            'canWrite' => $this->settings->canWrite(),
            'monitorAppBase' => $this->monitorAppBaseUrl($monitorId),
            'monitorUrl' => (string) ($this->monitorSummary['url'] ?? ''),
        ];

        // The four original pages read their data under their own keys; the others share 'report' and 'reportRaw'.
        $legacyKeys = [
            'broken_links' => ['brokenLinks', 'brokenLinksRaw', 'broken links'],
            'mixed_content' => ['mixedContent', 'mixedContentRaw', 'mixed content'],
            'lighthouse' => ['lighthouseReport', 'lighthouseRaw', 'lighthouse'],
            'application_health' => ['applicationHealthChecks', 'applicationHealthRaw', 'application health'],
        ];
        $checkTabs = [];
        foreach (OverviewRows::CHECKS as $type => $config) {
            [$rowsKey, $rawKey, $label] = $legacyKeys[$type] ?? ['report', 'reportRaw', strtolower($config['title'])];
            $checkTabs[$config['tab']] = ['type' => $type, 'label' => $label, 'rowsKey' => $rowsKey, 'rawKey' => $rawKey];
        }

        if (isset($checkTabs[$tab])) {
            $config = $checkTabs[$tab];
            [$endpoint, $extractRows] = self::checkSource($config['type'], $monitorId);
            $result = $this->fetchCheckData($config['type'], $endpoint, $extractRows);
            if ($config['type'] === 'broken_links') {
                $result['rows'] = $this->addEditTargets($result['rows']);
            }
            $check = $this->checksByType[$config['type']] ?? [];
            $checkResult = $check['result'] ?? null;
            $summary = isset($check['summary']) && $check['summary'] !== '' ? (string) $check['summary'] : null;
            $extra = [
                $config['rowsKey'] => $result['rows'],
                $config['rawKey'] => $result['raw'],
                'fetchError' => $result['fetchError'],
                'statusClass' => ViewHelpers::resolveStatusClass($checkResult, $summary),
                'statusMessage' => ViewHelpers::resolveStatusMessage($config['label'], $checkResult, $summary),
                'checkType' => $config['type'],
                'checkConfig' => OverviewRows::CHECKS[$config['type']],
                // A 422 is Oh Dear having nothing to show yet, so the verdict still comes from the check's own status.
                'verdict' => $result['fetchError'] && ($result['raw']['status'] ?? null) !== 422
                    ? null
                    : OverviewRows::summarize($config['type'], $check, $result['fetchError'] ? [] : $result['rows'], null),
            ];
            $this->view->render('pages/'.$tab, $common + $extra);

            return;
        }

        if ($tab === 'settings') {
            $this->view->render('pages/settings', [
                'monitorId' => $monitorId,
                'monitorUrl' => (string) ($this->monitorSummary['url'] ?? ''),
                'monitorAppBase' => $this->monitorAppBaseUrl($monitorId),
                'canWrite' => $this->settings->canWrite(),
                // The secret stays on the server: the form only learns whether one is set.
                'hasHealthCheckSecret' => $this->settings->getHealthCheckSecret() !== '',
                'enabledChecks' => $this->settings->getEnabledHealthChecks(),
                'clientId' => $this->settings->getClientID(),
                'debugMode' => $this->settings->getDebugMode(),
                'appBaseUrl' => OhDearUrls::appBase(),
            ]);

            return;
        }

        // Overview (default tab): one row per check, worded like the checks overview in the Oh Dear app.
        $this->view->render('pages/overview', $common + [
            'monitorId' => $monitorId,
            'rows' => $this->buildOverviewRows(),
            'disabledRows' => $this->buildDisabledOverviewRows(),
        ]);
    }

    public function renderTabs(string $activeTab): void
    {
        $baseUrl = Html::adminUrl();
        $monitorId = $this->settings->getMonitorId();
        $this->view->render('tabs', [
            'tabs' => ViewHelpers::buildTabData($baseUrl, $activeTab),
            'monitorId' => $monitorId,
            'monitorAppBase' => $this->monitorAppBaseUrl($monitorId),
            'availableChecks' => $this->availableChecks,
        ]);
    }

    /**
     * The check pages poll this (task `status`) to learn when a check has finished a new run. It answers whether
     * the check's latest run differs from the one the page shows, and clears the cached reports when it does, so
     * the reload shows the new results.
     *
     * @return array{status: int, body: array<string, mixed>}
     */
    public function checkStatus(int $checkId, string $shownEndedAt): array
    {
        $client = $this->settings->createApiClient();
        $monitorId = $this->settings->getMonitorId();
        if (! $client || ! $monitorId || $checkId <= 0) {
            return ['status' => 400, 'body' => ['success' => false]];
        }

        $result = $client->get('monitors/'.$monitorId, 10);
        if ($result['error'] !== null) {
            return ['status' => 502, 'body' => ['success' => false]];
        }

        $endedAt = '';
        foreach ($result['data']['checks'] ?? [] as $check) {
            if (is_array($check) && abs((int) ($check['id'] ?? 0)) === $checkId) {
                $endedAt = (string) ($check['latest_run_ended_at'] ?? '');
            }
        }

        $changed = $endedAt !== '' && $endedAt !== $shownEndedAt;
        if ($changed) {
            $this->clearApiCache();
        }

        return ['status' => 200, 'body' => ['success' => true, 'data' => ['changed' => $changed, 'endedAt' => $endedAt]]];
    }

    private function prepareMonitorState(): void
    {
        $client = $this->settings->createApiClient();
        $monitorId = $this->settings->getMonitorId();
        $this->monitorId = $monitorId;
        if (! $client || ! $monitorId) {
            return;
        }

        $cacheKey = 'ohdear_monitor_'.$monitorId;
        $cached = Store::get($cacheKey);

        $result = $client->get('monitors/'.$monitorId);
        if ($result['error'] !== null) {
            // API failed — fall back to cached data if available
            if (is_array($cached)) {
                $this->apiError = ['type' => 'stale_cache', 'status' => 0];
                $this->assignMonitorState($cached);

                return;
            }

            $errorType = $result['error']['type'] ?? 'unknown';
            $status = $result['error']['status'] ?? 0;
            $this->apiError = ['type' => $errorType, 'status' => $status];

            return;
        }

        Store::set($cacheKey, $result['data'], 120);
        $this->assignMonitorState($result['data']);
    }

    private function assignMonitorState(array $monitor): void
    {
        $this->checksByType = [];
        $this->disabledChecks = [];
        $checks = [];
        foreach ($monitor['checks'] ?? [] as $check) {
            $normalized = [
                'id' => $check['id'] ?? null,
                'type' => $check['type'] ?? null,
                'label' => $check['label'] ?? null,
                'enabled' => $check['enabled'] ?? null,
                'result' => $check['latest_run_result'] ?? ($check['result'] ?? null),
                'summary' => $check['summary'] ?? null,
                'endedAt' => $check['latest_run_ended_at'] ?? null,
            ];
            if (isset($check['enabled'], $check['type']) && ! $check['enabled'] && isset(OverviewRows::CHECKS[$check['type']])) {
                $this->disabledChecks[(string) $check['type']] = $normalized;
            }
            if (! empty($check['type']) && (! isset($check['enabled']) || $check['enabled'])) {
                $type = (string) $check['type'];
                $checks[] = $type;
                $this->checksByType[$type] = $normalized;
            }
        }
        $this->availableChecks = $checks;
        $url = (string) ($monitor['url'] ?? '');
        $label = (string) ($monitor['label'] ?? '');
        $this->monitorSummary = [
            'label' => $label !== '' ? $label : (string) (parse_url($url, PHP_URL_HOST) ?: $url),
            'url' => $url,
        ];
    }

    /**
     * The enabled checks the extension has a tab for, each with its verdict and when it last ran.
     *
     * @return list<array<string, mixed>>
     */
    private function buildOverviewRows(): array
    {
        $monitorId = $this->settings->getMonitorId();
        $rows = [];

        foreach (OverviewRows::CHECKS as $type => $config) {
            if (! in_array($type, $this->availableChecks, true)) {
                continue;
            }

            $check = $this->checksByType[$type] ?? [];
            $data = [];
            $crawledTotal = null;
            $fetchError = false;

            // A check that has not run yet has no report to fetch.
            if ($monitorId && ! empty($check['endedAt'])) {
                [$endpoint, $extractRows] = self::checkSource($type, $monitorId);
                $result = $this->fetchCheckData($type, $endpoint, $extractRows);
                // A 422 means Oh Dear has nothing to show yet, which reads as "waiting", not as a failure.
                $fetchError = $result['fetchError'] && ($result['raw']['status'] ?? null) !== 422;
                $data = is_array($result['rows']) ? $result['rows'] : [];

                if (! $fetchError && in_array($type, ['broken_links', 'mixed_content'], true)) {
                    $crawledTotal = $this->fetchCrawledUrlsTotal($monitorId);
                }
            }

            $summary = $fetchError
                ? ['headline' => null, 'details' => null, 'message' => 'Could not load the latest results from Oh Dear.']
                : OverviewRows::summarize($type, $check, $data, $crawledTotal);

            $endedAt = is_string($check['endedAt'] ?? null) ? $check['endedAt'] : '';

            $rows[] = $summary + [
                'type' => $type,
                'title' => $config['title'],
                'tab' => $config['tab'],
                'status' => OverviewRows::status(isset($check['result']) ? (string) $check['result'] : null),
                'checkId' => (int) ($check['id'] ?? 0),
                'checkedAt' => $endedAt,
                'checkedAgo' => self::timeAgo($endedAt),
                'reportUrl' => $this->monitorId > 0 ? $this->monitorAppBaseUrl($this->monitorId).'/'.$config['report'] : '',
                'docsUrl' => $config['docs'],
            ];
        }

        return $rows;
    }

    /**
     * Where a check's report comes from, and whether its rows sit under 'data' (a list) or are the response itself.
     * Uptime reads the downtime periods of the past 30 days.
     *
     * @return array{0: string, 1: bool}
     */
    private static function checkSource(string $type, int $monitorId): array
    {
        $now = time();

        return match ($type) {
            'broken_links' => ["broken-links/{$monitorId}", true],
            'mixed_content' => ["mixed-content/{$monitorId}", true],
            'lighthouse' => ["monitors/{$monitorId}/lighthouse-reports/latest", false],
            'application_health' => ["monitors/{$monitorId}/application-health-checks", true],
            'uptime' => ["monitors/{$monitorId}/downtime?filter[started_at]=".gmdate('YmdHis', $now - 30 * 86400).'&filter[ended_at]='.gmdate('YmdHis', $now), true],
            'certificate_health' => ["certificate-health/{$monitorId}", false],
            'cron' => ["monitors/{$monitorId}/cron-checks", true],
            'sitemap' => ["sitemap/{$monitorId}", false],
            'dns' => ["monitors/{$monitorId}/dns-history-items", true],
            'domain' => ["monitors/{$monitorId}/domain", false],
            'dns_blocklist' => ["monitors/{$monitorId}/dns-blocklist-history-items", true],
            'ports' => ["monitors/{$monitorId}/ports-history-items", true],
            default => throw new \InvalidArgumentException('No report source for check type '.$type),
        };
    }

    /**
     * The checks the extension has a tab for that are turned off on this monitor, so they can be enabled from here.
     *
     * @return list<array<string, mixed>>
     */
    private function buildDisabledOverviewRows(): array
    {
        $rows = [];

        foreach (OverviewRows::CHECKS as $type => $config) {
            $check = $this->disabledChecks[$type] ?? null;
            if ($check === null) {
                continue;
            }

            $rows[] = [
                'type' => $type,
                'title' => $config['title'],
                'description' => $config['description'],
                'docsUrl' => $config['docs'],
                'checkId' => (int) ($check['id'] ?? 0),
            ];
        }

        return $rows;
    }

    /**
     * "8 hours ago" for a run time from Oh Dear, which gives it in UTC; '' when it is missing or unreadable.
     */
    private static function timeAgo(string $datetime): string
    {
        $timestamp = trim($datetime) !== '' ? strtotime($datetime) : false;
        if ($timestamp === false) {
            return '';
        }

        $now = time();

        return Html::timeDiff(min($timestamp, $now), $now).' ago';
    }

    /**
     * Adds where each broken link can be fixed ('edit_target').
     * Users who may not edit it still get it.
     * The page then shows Unlink and Edit locked.
     *
     * @param  array<array-key, mixed>  $rows
     * @return array<array-key, mixed>
     */
    private function addEditTargets(array $rows): array
    {
        $locator = new BrokenLinkLocator();
        foreach ($rows as $index => $row) {
            if (! is_array($row)) {
                continue;
            }
            $rows[$index]['edit_target'] = $locator->locate(
                (string) ($row['found_on_url'] ?? $row['source_url'] ?? $row['found_on'] ?? ''),
                (string) ($row['crawled_url'] ?? $row['url'] ?? ''),
            );
        }

        return $rows;
    }

    private function fetchCheckData(string $checkType, string $endpoint, bool $extractRows = true): array
    {
        $client = $this->settings->createApiClient();
        $monitorId = $this->settings->getMonitorId();
        if (! $client || ! $monitorId || ! in_array($checkType, $this->availableChecks, true)) {
            return ['rows' => [], 'raw' => [], 'fetchError' => false];
        }

        $cacheKey = 'ohdear_check_'.$checkType.'_'.$monitorId;
        $cached = Store::get($cacheKey);

        $result = $client->get($endpoint, 20);
        if ($result['error'] !== null) {
            // Fall back to cached data if available
            if (is_array($cached)) {
                $raw = $cached;
                $rows = $extractRows ? ($raw['data'] ?? []) : $raw;

                return ['rows' => is_array($rows) ? $rows : [], 'raw' => $raw, 'fetchError' => false];
            }

            return ['rows' => [], 'raw' => $result['error'], 'fetchError' => true];
        }

        $raw = $result['data'];
        Store::set($cacheKey, $raw, 120);
        $rows = $extractRows ? ($raw['data'] ?? []) : $raw;

        return ['rows' => is_array($rows) ? $rows : [], 'raw' => $raw, 'fetchError' => false];
    }

    /**
     * Total URLs discovered in the latest crawl (Oh Dear: GET crawled-urls/{monitor}/summary).
     */
    private function fetchCrawledUrlsTotal(int $monitorId): ?int
    {
        $client = $this->settings->createApiClient();
        if (! $client) {
            return null;
        }

        $cacheKey = 'ohdear_crawled_urls_summary_'.$monitorId;
        $cached = Store::get($cacheKey);
        if (is_numeric($cached)) {
            return (int) $cached;
        }

        $result = $client->get("crawled-urls/{$monitorId}/summary", 20);
        if ($result['error'] !== null) {
            return null;
        }

        $payload = $result['data'];
        $total = null;
        if (is_array($payload) && isset($payload['data']['total']) && is_numeric($payload['data']['total'])) {
            $total = (int) $payload['data']['total'];
        }

        if ($total !== null) {
            Store::set($cacheKey, $total, 120);
        }

        return $total;
    }

    private function handleRequestRun(): void
    {
        if (! Request::can('core.manage')) {
            Request::deny();
        }
        $checkId = Request::postInt('check_id');
        $tab = (string) preg_replace('/[^a-z0-9_\-]/', '', strtolower(Request::post('tab', 'cmd'))) ?: 'broken-links';
        if ($checkId <= 0) {
            Request::redirect(['tab' => $tab, 'recheck' => 'invalid']);

            return;
        }

        $client = $this->settings->createApiClient();
        $error = $client
            ? $client->post('checks/'.$checkId.'/request-run', ['monitor_id' => $this->settings->getMonitorId()], 20)['error']
            : ['type' => 'no_client'];

        $status = match (true) {
            $error === null => 'ok',
            ($error['type'] ?? '') === 'missing_scope' => 'readonly',
            ($error['type'] ?? '') === 'no_permission' => 'no_permission',
            ($error['type'] ?? '') === 'rate_limited' => 'limited',
            default => 'fail',
        };
        if ($status === 'ok') {
            $this->clearApiCache();
        }
        // A refused run says how long Oh Dear makes you wait, so the dialog can say so.
        $query = ['tab' => $tab, 'recheck' => $status];
        if ($status === 'limited') {
            $query['wait'] = abs((int) ($error['minutes'] ?? 0));
        }
        Request::redirect($query);
    }

    private function monitorAppBaseUrl(int $monitorId): string
    {
        if ($monitorId <= 0) {
            return '';
        }

        return rtrim(OhDearUrls::appBase(), '/').'/monitors/'.$monitorId;
    }

    private function clearApiCache(): void
    {
        $monitorId = $this->settings->getMonitorId();
        if (! $monitorId) {
            return;
        }
        Store::delete('ohdear_monitor_'.$monitorId);
        foreach (array_keys(OverviewRows::CHECKS) as $type) {
            Store::delete('ohdear_check_'.$type.'_'.$monitorId);
        }
        Store::delete('ohdear_crawled_urls_summary_'.$monitorId);
    }

    private function handleSaveHealthEndpointSettings(): void
    {
        if (! Request::can('core.manage')) {
            Request::deny();
        }

        // The form never shows the saved secret, so an empty field keeps it; the checkbox removes it.
        $secret = Request::post('ohdear_health_check_secret', 'raw');
        if (Request::post('ohdear_clear_health_check_secret') !== '') {
            $this->settings->setHealthCheckSecret('');
        } elseif (trim($secret) !== '') {
            $this->settings->setHealthCheckSecret($secret);
        }

        Request::redirect(['tab' => 'settings', 'updated' => 'health']);
    }

    private function handleSaveHealthChecksSettings(): void
    {
        if (! Request::can('core.manage')) {
            Request::deny();
        }

        $submitted = Request::postList('ohdear_health_checks');
        $healthChecks = array_values(array_intersect($submitted, Settings::DEFAULT_HEALTH_CHECKS));
        $this->settings->setEnabledHealthChecks($healthChecks);

        Request::redirect(['tab' => 'settings', 'updated' => 'checks']);
    }

    private function handleSaveDebugSettings(): void
    {
        if (! Request::can('core.manage')) {
            Request::deny();
        }

        $this->settings->setDebugMode(Request::post('ohdear_debug_mode') !== '');

        Request::redirect(['tab' => 'settings', 'updated' => 'debug']);
    }

    /**
     * Forget the connection to Oh Dear on this site. The health endpoint settings stay, so reconnecting
     * does not change what the site reports. Oh Dear has no endpoint to revoke a token from here,
     * so the settings page tells people where to revoke it in Oh Dear.
     */
    private function handleDisconnect(): void
    {
        if (! Request::can('core.manage')) {
            Request::deny();
        }
        $this->clearApiCache();
        $this->settings->disconnect();
        Request::redirect(['disconnected' => '1']);
    }

    /**
     * Turn a check on or off in Oh Dear from the overview. A disabled check keeps its history there.
     */
    private function handleSetCheckEnabled(bool $enable): void
    {
        if (! Request::can('core.manage')) {
            Request::deny();
        }
        $action = $enable ? 'enable' : 'disable';
        $param = $enable ? 'enabled' : 'disabled';
        $checkId = Request::postInt('check_id');
        $checkType = Request::post('check_type', 'cmd');
        $monitorId = $this->settings->getMonitorId();

        if ($checkId <= 0 || ! isset(OverviewRows::CHECKS[$checkType]) || ! $monitorId) {
            Request::redirect(['tab' => 'overview', $param => 'fail']);

            return;
        }

        $client = $this->settings->createApiClient();
        $error = $client
            ? $client->post('checks/'.$checkId.'/'.$action, ['monitor_id' => $monitorId, 'check_type' => $checkType], 20)['error']
            : ['type' => 'no_client'];

        $status = match (true) {
            $error === null => 'ok',
            ($error['type'] ?? '') === 'missing_scope' => 'readonly',
            ($error['type'] ?? '') === 'no_permission' => 'no_permission',
            default => 'fail',
        };
        if ($status === 'ok') {
            $this->clearApiCache();
        }
        Request::redirect(['tab' => 'overview', $param => $status]);
    }
}
