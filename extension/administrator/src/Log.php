<?php

/**
 * @copyright   (C) 2026 Oh Dear
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

namespace OhDear\Component\OhDear\Administrator;

use Throwable;

defined('_JEXEC') or exit;

/**
 * Writes the extension's diagnostics to the PHP error log, only when the site runs with Debug System on or the
 * extension's own debug mode is on.
 */
final class Log
{
    public static function error(string $message): void
    {
        if (! self::enabled()) {
            return;
        }

        error_log('[Oh Dear] '.$message);
    }

    /**
     * Logging never breaks the request it reports on, so a store that cannot be read means no logging.
     */
    private static function enabled(): bool
    {
        if (defined('JDEBUG') && JDEBUG) {
            return true;
        }

        try {
            return (bool) Store::get('ohdear_debug_mode', false);
        } catch (Throwable $e) {
            return false;
        }
    }
}
