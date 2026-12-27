<?php

/**
 * @copyright   (C) 2026 Oh Dear
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

namespace OhDear\Component\OhDear\Administrator;

defined('_JEXEC') or exit;
/**
 * Static helpers for template rendering (colors, formatting, status resolution).
 */
final class ViewHelpers
{
    public const EDIT_ARTICLE_DENIED = 'You need permission to edit this article.';

    public const EDIT_MODULE_DENIED = 'You need permission to edit this module.';

    private static int $lockedCount = 0;

    /**
     * Shows a button the user may not use, with a tooltip that says why.
     * It stays visible, so users can see the feature exists.
     * It has no form, so nothing can submit it.
     * The inert wrapper keeps clicks and keyboard focus off the inner button.
     * The server refuses the action too.
     * This only changes what the user sees.
     */
    public static function lockedButton(string $label, string $reason, string $class = ''): string
    {
        $tooltipId = 'ohdear-locked-'.(++self::$lockedCount);

        return '<span class="ohdear-locked" role="button" tabindex="0" aria-disabled="true"'
            .' aria-label="'.Html::e($label).'" aria-describedby="'.$tooltipId.'">'
            .'<span class="ohdear-locked__control" inert>'
            .'<button type="button"'.($class !== '' ? ' class="'.Html::e($class).'"' : '').' disabled>'.Html::e($label).'</button>'
            .'</span>'
            .'<span class="ohdear-locked__tooltip" role="tooltip" id="'.$tooltipId.'">'
            .'<strong>Not available</strong> '.Html::e($reason)
            .'</span>'
            .'</span>';
    }

    /**
     * A status word or flag from the page URL, such as `recheck=ok`, for showing a notice.
     */
    public static function queryKey(string $name): string
    {
        return Request::queryKey($name);
    }

    /**
     * Return a hex color based on a Lighthouse score (0–100).
     */
    public static function getScoreColor(?float $score): string
    {
        if ($score === null) {
            return '#94a3b8';
        }
        if ($score >= 90) {
            return '#10b981';
        }
        if ($score >= 50) {
            return '#f59e0b';
        }

        return '#ef4444';
    }

    /**
     * Return a soft fill color for Lighthouse score circles.
     */
    public static function getScoreFillColor(?float $score): string
    {
        if ($score === null) {
            return '#f8fafc';
        }
        if ($score >= 90) {
            return '#ecfdf5';
        }
        if ($score >= 50) {
            return '#fffbeb';
        }

        return '#fef2f2';
    }

    /**
     * Format a millisecond value for human display.
     */
    public static function formatMs(?float $ms): string
    {
        if ($ms === null) {
            return '—';
        }
        if ($ms < 1000) {
            return round($ms).' ms';
        }

        return number_format($ms / 1000, 2).' s';
    }

    public static function formatLighthouseMetricValue(?float $value, int $decimals = 0, string $unit = ''): string
    {
        if ($value === null) {
            return '?';
        }

        $formatted = number_format($value, $decimals, '.', ' ');

        return $unit === '' ? $formatted : "{$formatted} {$unit}";
    }

    /**
     * @param  list<mixed>  $issues
     * @return array<string, mixed>|null
     */
    public static function findLighthouseIssue(array $issues, string $field, string $value): ?array
    {
        foreach ($issues as $issue) {
            if (! is_array($issue)) {
                continue;
            }

            if (($issue[$field] ?? null) === $value) {
                /** @var array<string, mixed> $issue */
                return $issue;
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>|null  $issue
     */
    public static function buildLighthouseIssueLabel(?array $issue, string $unit = '', int $decimals = 0): ?string
    {
        if ($issue === null) {
            return null;
        }

        if (isset($issue['category'], $issue['notificationThreshold'])) {
            return 'below expected '.number_format((float) $issue['notificationThreshold'], 0, '.', ' ');
        }

        if (isset($issue['metric'], $issue['notificationThreshold'])) {
            $threshold = number_format((float) $issue['notificationThreshold'], $decimals, '.', ' ');

            return trim("above expected {$threshold} {$unit}");
        }

        $message = $issue['message'] ?? null;

        return is_string($message) && $message !== '' ? $message : null;
    }

    /**
     * Map an Oh Dear check result string to a CSS status class.
     */
    public static function resolveStatusClass(?string $result, ?string $summary = null): string
    {
        return match (strtolower((string) $result)) {
            'succeeded', 'ok', 'passed' => 'ohdear-status--ok',
            'failed', 'error', 'down' => 'ohdear-status--err',
            'warning', 'degraded' => 'ohdear-status--warn',
            'pending', 'queued', 'running' => 'ohdear-status--pending',
            default => $summary ? 'ohdear-status--warn' : 'ohdear-status--pending',
        };
    }

    /**
     * Resolve a human-readable message for a check's status.
     */
    public static function resolveStatusMessage(string $checkName, ?string $result, ?string $summary = null): string
    {
        // Oh Dear's check summary is often a short label ("1 found", "None", "Warning"), which reads
        // badly as the card message. Only a summary written as a sentence replaces the default text.
        $summary = $summary !== null && preg_match('/[.!?]$/', trim($summary)) === 1 ? trim($summary) : null;

        return match (strtolower((string) $result)) {
            'succeeded', 'ok', 'passed' => $summary ?: "No {$checkName} issues found.",
            'failed', 'error', 'down' => $summary ?: "We found {$checkName} issues.",
            'warning', 'degraded' => $summary ?: "There are warnings for {$checkName}.",
            'pending', 'queued', 'running' => 'This check has been scheduled and results will be available soon',
            default => $summary ?: 'Status unknown',
        };
    }

    /**
     * The status dot next to the monitor name: the worst result across its checks,
     * like the monitor header in the Oh Dear app.
     *
     * @param  array<array-key, array<string, mixed>>  $checks  normalized checks with 'result' and 'summary'
     */
    public static function overallStatusClass(array $checks): string
    {
        $classes = array_map(
            static fn(array $check) => self::resolveStatusClass(
                isset($check['result']) ? (string) $check['result'] : null,
                isset($check['summary']) ? (string) $check['summary'] : null,
            ),
            $checks,
        );

        foreach (['ohdear-status--err', 'ohdear-status--warn', 'ohdear-status--ok'] as $class) {
            if (in_array($class, $classes, true)) {
                return $class;
            }
        }

        return 'ohdear-status--pending';
    }

    /**
     * "Checked 5 minutes ago" for a run time from Oh Dear, or '' when it is missing or unreadable.
     */
    public static function checkedAgoLabel(mixed $datetime): string
    {
        $timestamp = is_string($datetime) && trim($datetime) !== '' ? strtotime($datetime) : false;
        if ($timestamp === false) {
            return '';
        }

        $now = time();

        return 'Checked '.Html::timeDiff(min($timestamp, $now), $now).' ago';
    }

    /**
     * The alert style (icon and tint) for a check status class.
     */
    public static function alertTypeForStatusClass(string $statusClass): string
    {
        return match ($statusClass) {
            'ohdear-status--err' => 'error',
            'ohdear-status--warn' => 'warning',
            'ohdear-status--ok' => 'success',
            default => 'info',
        };
    }

    /**
     * Build tab navigation data (URLs, CSS classes, aria attributes).
     */
    public static function buildTabData(string $baseUrl, string $activeTab): array
    {
        $tabs = array_merge(['overview'], array_column(OverviewRows::CHECKS, 'tab'), ['settings']);
        $result = [];

        foreach ($tabs as $tab) {
            $isActive = $activeTab === $tab;
            $result[$tab] = [
                'url' => $baseUrl.'&tab='.$tab,
                'class' => $isActive ? 'menu__link is-active' : 'menu__link',
                'ariaCurrent' => $isActive ? ' aria-current="page"' : '',
            ];
        }

        return $result;
    }

    /**
     * Build the OAuth authorization URL (PKCE authorization code grant).
     */
    public static function buildOAuthUrl(string $appBaseUrl, string $state, string $clientId, string $codeChallenge): string
    {
        return rtrim($appBaseUrl, '/').'/oauth/authorize?'.http_build_query([
            'client_id' => $clientId,
            'redirect_uri' => Settings::redirectUri(),
            'response_type' => 'code',
            'scope' => 'mcp:read mcp:write',
            'state' => $state,
            'code_challenge' => $codeChallenge,
            'code_challenge_method' => 'S256',
        ]);
    }
}
