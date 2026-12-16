<?php

/**
 * @copyright   (C) 2026 Oh Dear
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

namespace OhDear\Component\OhDear\Administrator;

defined('_JEXEC') or exit;
/**
 * A client that answers Oh Dear REST API style requests, like `monitors/{id}` or `checks/{id}/request-run`.
 *
 * McpClient answers them through the Oh Dear MCP server with the site's OAuth token, in the shape the REST API
 * uses. Callers depend on this interface so tests can stand in for the connection.
 */
interface OhDearClient
{
    /**
     * @return array{data: ?array<string, mixed>, error: ?array<string, mixed>}
     */
    public function get(string $endpoint, int $timeout = 15): array;

    /**
     * @param  array<string, mixed>  $body
     * @return array{data: ?array<string, mixed>, error: ?array<string, mixed>}
     */
    public function post(string $endpoint, array $body = [], int $timeout = 15): array;
}
