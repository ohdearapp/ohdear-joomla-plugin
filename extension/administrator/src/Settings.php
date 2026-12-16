<?php

/**
 * @copyright   (C) 2026 Oh Dear
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

namespace OhDear\Component\OhDear\Administrator;

use Joomla\CMS\Factory;

defined('_JEXEC') or exit;

/**
 * Typed access to the extension's stored settings.
 */
class Settings
{
    public const DEFAULT_HEALTH_CHECKS = [
        'Database',
        'DiskSpace',
        'ScheduledTasks',
        'PHPVersion',
        'JoomlaVersion',
        'ExtensionUpdates',
    ];

    private Http $http;

    public function __construct(?Http $http = null)
    {
        $this->http = $http ?? new Http();
    }

    public function getMonitorId(): int
    {
        return abs((int) Store::get('ohdear_monitor_id', 0));
    }

    public function getHealthCheckSecret(): string
    {
        return (string) Store::get('ohdear_health_check_secret', '');
    }

    /**
     * @return list<string>
     */
    public function getEnabledHealthChecks(): array
    {
        $checks = Store::get('ohdear_health_checks', self::DEFAULT_HEALTH_CHECKS);

        return is_array($checks) ? array_values(array_map('strval', $checks)) : self::DEFAULT_HEALTH_CHECKS;
    }

    public function setMonitorId(int $id): void
    {
        if ($id <= 0) {
            Store::delete('ohdear_monitor_id');

            return;
        }

        Store::set('ohdear_monitor_id', $id);
    }

    public function setHealthCheckSecret(string $secret): void
    {
        $secret = trim($secret);

        if ($secret === '') {
            Store::delete('ohdear_health_check_secret');

            return;
        }

        Store::set('ohdear_health_check_secret', $secret);
    }

    /**
     * @param  list<string>  $checks
     */
    public function setEnabledHealthChecks(array $checks): void
    {
        Store::set('ohdear_health_checks', array_values(array_intersect($checks, self::DEFAULT_HEALTH_CHECKS)));
    }

    /**
     * @return array{access_token?: string, refresh_token?: string, expires_at?: int}
     */
    public function getOAuthTokens(): array
    {
        $tokens = Store::get('ohdear_oauth_tokens', []);

        return is_array($tokens) ? $tokens : [];
    }

    /**
     * Whether this site is connected to Oh Dear: it has an OAuth token and knows which monitor is its own.
     */
    public function isConnected(): bool
    {
        return ($this->getOAuthTokens()['access_token'] ?? '') !== '' && $this->getMonitorId() > 0;
    }

    /**
     * @param  array{access_token?: string, refresh_token?: string, expires_at?: int}  $tokens
     */
    public function setOAuthTokens(array $tokens): void
    {
        Store::set('ohdear_oauth_tokens', [
            'access_token' => (string) ($tokens['access_token'] ?? ''),
            'refresh_token' => (string) ($tokens['refresh_token'] ?? ''),
            'expires_at' => (int) ($tokens['expires_at'] ?? 0),
        ]);
    }

    /**
     * Whether the extension may use write actions (ignore a broken link, request a recheck, enable or disable a
     * check). Only a connection whose token says it lacks the write scope returns false; Oh Dear still checks
     * every call.
     */
    public function canWrite(): bool
    {
        $scopes = self::scopesFromAccessToken((string) ($this->getOAuthTokens()['access_token'] ?? ''));

        return $scopes === null || in_array(McpClient::WRITE_SCOPE, $scopes, true);
    }

    /**
     * Read the `scopes` claim from an Oh Dear (Passport) access token, which is a JWT. The signature is not
     * checked: this only decides which buttons to show, and Oh Dear still enforces the scopes on every call.
     *
     * @return list<string>|null null when the token is missing or not readable
     */
    public static function scopesFromAccessToken(string $accessToken): ?array
    {
        $parts = explode('.', $accessToken);
        if (count($parts) !== 3) {
            return null;
        }

        $payload = base64_decode(strtr($parts[1], '-_', '+/'), true);
        $claims = $payload === false ? null : json_decode($payload, true);
        if (! is_array($claims) || ! is_array($claims['scopes'] ?? null)) {
            return null;
        }

        return array_values(array_filter($claims['scopes'], 'is_string'));
    }

    public function clearOAuthTokens(): void
    {
        Store::delete('ohdear_oauth_tokens');
    }

    /**
     * The client for this site's Oh Dear connection, or null when it is not connected or the token could not be
     * refreshed. OAuth tokens only work on the Oh Dear MCP endpoint, so it is always an McpClient.
     */
    public function createApiClient(): ?OhDearClient
    {
        $tokens = $this->getOAuthTokens();

        if (empty($tokens['access_token'])) {
            return null;
        }

        if (isset($tokens['expires_at']) && time() >= ((int) $tokens['expires_at'] - 300)) {
            if (! $this->refreshTokens()) {
                return null;
            }
            $tokens = $this->getOAuthTokens();
        }

        return new McpClient((string) $tokens['access_token'], '', $this->http);
    }

    /**
     * Forget the connection: the token and the monitor. The health endpoint settings and the OAuth client stay,
     * so reconnecting picks up where the site left off.
     */
    public function disconnect(): void
    {
        Store::delete('ohdear_oauth_tokens');
        Store::delete('ohdear_monitor_id');
    }

    public function getClientID(): string
    {
        return (string) Store::get('ohdear_client_id', '');
    }

    public function setClientID(string $id): void
    {
        Store::set('ohdear_client_id', $id);
    }

    /**
     * Where Oh Dear sends the browser back after the consent screen.
     */
    public static function redirectUri(): string
    {
        return Html::adminUrl(['ohdear_callback' => '1'], true);
    }

    /**
     * Register this site as an OAuth client with Oh Dear (dynamic client registration) and store the client ID.
     * Returns whether it worked.
     */
    public function registerOAuthClient(): bool
    {
        $siteName = (string) Factory::getApplication()->get('sitename', '');

        $response = $this->http->post(
            rtrim(OhDearUrls::appBase(), '/').'/oauth/register',
            (string) json_encode([
                'client_name' => 'Oh Dear Joomla Extension - '.$siteName,
                'redirect_uris' => [self::redirectUri()],
                'grant_types' => ['authorization_code', 'refresh_token'],
                'response_types' => ['code'],
                'token_endpoint_auth_method' => 'none',
            ]),
            ['Content-Type' => 'application/json', 'Accept' => 'application/json'],
        );

        $data = $response['status'] === 201 ? json_decode($response['body'], true) : null;

        if (is_array($data) && ! empty($data['client_id'])) {
            $this->setClientID((string) $data['client_id']);

            return true;
        }

        Log::error('OAuth: Client registration failed. Status='.$response['status'].' Body='.($response['error'] ?? substr($response['body'], 0, 500)));

        return false;
    }

    public function getDebugMode(): bool
    {
        return (bool) Store::get('ohdear_debug_mode', false);
    }

    public function setDebugMode(bool $enabled): void
    {
        Store::set('ohdear_debug_mode', $enabled);
    }

    /**
     * Exchange the code from the consent screen for tokens.
     *
     * @return array{status: int, body: string, error: ?string}
     */
    public function requestTokens(string $code, string $codeVerifier): array
    {
        return $this->http->post(
            rtrim(OhDearUrls::appBase(), '/').'/oauth/token',
            http_build_query([
                'grant_type' => 'authorization_code',
                'client_id' => $this->getClientID(),
                'redirect_uri' => self::redirectUri(),
                'code' => $code,
                'code_verifier' => $codeVerifier,
            ]),
            ['Content-Type' => 'application/x-www-form-urlencoded', 'Accept' => 'application/json'],
        );
    }

    private function refreshTokens(): bool
    {
        $tokens = $this->getOAuthTokens();
        $refreshToken = $tokens['refresh_token'] ?? '';
        if (! $refreshToken) {
            return false;
        }

        $response = $this->http->post(
            rtrim(OhDearUrls::appBase(), '/').'/oauth/token',
            http_build_query([
                'grant_type' => 'refresh_token',
                'refresh_token' => $refreshToken,
                'client_id' => $this->getClientID(),
            ]),
            ['Content-Type' => 'application/x-www-form-urlencoded', 'Accept' => 'application/json'],
        );

        if ($response['error'] !== null) {
            Log::error('OAuth: Token refresh request failed: '.$response['error']);

            return false;
        }

        $data = json_decode($response['body'], true);

        if ($response['status'] === 400 && is_array($data) && ($data['error'] ?? '') === 'invalid_grant') {
            Log::error('OAuth: Refresh token expired or revoked. User must reconnect.');
            $this->clearOAuthTokens();

            return false;
        }

        if ($response['status'] !== 200 || ! is_array($data) || empty($data['access_token'])) {
            Log::error('OAuth: Unexpected token refresh response. Status='.$response['status'].' Body='.substr($response['body'], 0, 500));

            return false;
        }

        $this->setOAuthTokens([
            'access_token' => (string) $data['access_token'],
            'refresh_token' => (string) ($data['refresh_token'] ?? $refreshToken),
            'expires_at' => time() + (int) ($data['expires_in'] ?? 86400),
        ]);

        return true;
    }
}
