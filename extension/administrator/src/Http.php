<?php

/**
 * @copyright   (C) 2026 Oh Dear
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

namespace OhDear\Component\OhDear\Administrator;

use Joomla\CMS\Http\HttpFactory;
use Throwable;

defined('_JEXEC') or exit;

/**
 * POST requests to Oh Dear through Joomla's HTTP client, answered in one shape across Joomla 4, 5 and 6.
 */
class Http
{
    /**
     * @param  array<string, string>  $headers
     * @return array{status: int, body: string, error: ?string}
     */
    public function post(string $url, string $body, array $headers, int $timeout = 15): array
    {
        try {
            $response = (new HttpFactory())->getHttp()->post($url, $body, $headers, $timeout);
        } catch (Throwable $e) {
            return ['status' => 0, 'body' => '', 'error' => $e->getMessage()];
        }

        return [
            'status' => (int) $response->getStatusCode(),
            'body' => (string) $response->getBody(),
            'error' => null,
        ];
    }
}
