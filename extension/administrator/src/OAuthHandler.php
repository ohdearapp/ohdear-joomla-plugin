<?php

/**
 * @copyright   (C) 2026 Oh Dear
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

namespace OhDear\Component\OhDear\Administrator;

use Joomla\CMS\Uri\Uri;

defined('_JEXEC') or exit;
/**
 * Handles the OAuth callback from Oh Dear to exchange a code for an access token.
 */
final class OAuthHandler
{
    public const STATE_KEY = 'ohdear.oauth_state';

    public const VERIFIER_KEY = 'ohdear.oauth_code_verifier';

    public function __construct(
        private Settings $settings,
    ) {}

    public function handleCallback(): void
    {
        $session = Request::session();
        $expectedState = (string) $session->get(self::STATE_KEY, '');
        $givenState = Request::queryString('state');
        $codeVerifier = (string) $session->get(self::VERIFIER_KEY, '');
        $session->remove(self::STATE_KEY);
        $session->remove(self::VERIFIER_KEY);

        if ($expectedState === '' || ! hash_equals($expectedState, $givenState) || $codeVerifier === '') {
            Request::redirect(['step' => 'connect', 'oauth_error' => 'state']);

            return;
        }

        $code = Request::queryString('code');
        if ($code === '') {
            Request::redirect(['step' => 'connect', 'oauth_error' => 'code']);

            return;
        }

        $response = $this->settings->requestTokens($code, $codeVerifier);

        if ($response['error'] !== null) {
            Log::error('OAuth: Token request failed: '.$response['error']);
            Request::redirect(['step' => 'connect', 'oauth_error' => 'request']);

            return;
        }

        $data = json_decode($response['body'], true);

        if (in_array($response['status'], [400, 401], true) || ! is_array($data) || empty($data['access_token'])) {
            Log::error('OAuth: Unexpected token response. Status='.$response['status'].' Body='.substr($response['body'], 0, 500));
            Request::redirect(['step' => 'connect', 'oauth_error' => 'token']);

            return;
        }

        $accessToken = (string) $data['access_token'];

        // Pick the monitor for this site from the ones the connection can see.
        $monitorResult = (new McpClient($accessToken))->listMonitors(10);

        if ($monitorResult['error'] !== null) {
            Log::error('OAuth: Monitor list failed after token exchange.');
            Request::redirect(['step' => 'connect', 'oauth_error' => 'monitor']);

            return;
        }

        $siteUrl = Uri::root();
        $monitorId = self::pickMonitorForSite($monitorResult['data']['data'] ?? [], $siteUrl);

        if ($monitorId <= 0) {
            Log::error('OAuth: No monitor on this connection matches '.$siteUrl.'.');
            Request::redirect(['step' => 'connect', 'oauth_error' => 'monitor']);

            return;
        }

        $this->settings->setMonitorId($monitorId);
        $this->settings->setOAuthTokens([
            'access_token' => $accessToken,
            'refresh_token' => (string) ($data['refresh_token'] ?? ''),
            'expires_at' => time() + (int) ($data['expires_in'] ?? 86400),
        ]);

        Request::redirect();
    }

    /**
     * The monitor whose host matches this site (ignoring "www."), or the only
     * monitor when the connection was limited to one.
     *
     * @param  array<int, mixed>  $monitors
     */
    public static function pickMonitorForSite(array $monitors, string $siteUrl): int
    {
        $normalize = static fn(string $url): string => preg_replace('/^www\./', '', strtolower((string) parse_url($url, PHP_URL_HOST))) ?? '';
        $siteHost = $normalize($siteUrl);

        $valid = array_values(array_filter($monitors, static fn($m) => is_array($m) && (int) ($m['id'] ?? 0) > 0));

        foreach ($valid as $monitor) {
            if ($siteHost !== '' && $normalize((string) ($monitor['url'] ?? '')) === $siteHost) {
                return (int) $monitor['id'];
            }
        }

        return count($valid) === 1 ? (int) $valid[0]['id'] : 0;
    }
}
