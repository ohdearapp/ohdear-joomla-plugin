<?php

/**
 * @copyright   (C) 2026 Oh Dear
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

namespace OhDear\Component\OhDear\Administrator;

defined('_JEXEC') or exit;

/**
 * Where Oh Dear lives. The OHDEAR_API_BASE and OHDEAR_APP_BASE environment variables point the extension at a
 * local or self-hosted Oh Dear, the way the WordPress plugin's filters do.
 */
final class OhDearUrls
{
    public static function apiBase(): string
    {
        $configured = getenv('OHDEAR_API_BASE');

        return is_string($configured) && $configured !== '' ? $configured : 'https://ohdear.app/api/';
    }

    /**
     * The web app origin, for OAuth, the MCP endpoint and links to Oh Dear. Defaults to the API base without its
     * trailing `/api`.
     */
    public static function appBase(): string
    {
        $configured = getenv('OHDEAR_APP_BASE');
        if (is_string($configured) && $configured !== '') {
            return $configured;
        }

        $trimmedApi = rtrim(self::apiBase(), '/');
        $derived = preg_replace('#/api$#', '', $trimmedApi) ?? $trimmedApi;
        if ($derived === '' || $derived === $trimmedApi) {
            return 'https://ohdear.app';
        }

        return $derived;
    }

    public static function mcpEndpoint(): string
    {
        $configured = getenv('OHDEAR_MCP_ENDPOINT');

        return is_string($configured) && $configured !== '' ? $configured : rtrim(self::appBase(), '/').'/mcp';
    }
}
