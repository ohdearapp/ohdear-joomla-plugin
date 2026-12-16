<?php

/**
 * @copyright   (C) 2026 Oh Dear
 * @license     GNU General Public License version 2 or later; see LICENSE
 */
defined('_JEXEC') or exit;

use Joomla\CMS\Factory;
use Joomla\CMS\Version;

/**
 * Refuses to install on PHP or Joomla versions the extension does not run on. Joomla 4.0 still runs on PHP 7.2,
 * so the manifest alone cannot stop an install there.
 */
class Com_OhdearInstallerScript
{
    private const MINIMUM_PHP = '8.0.0';

    private const MINIMUM_JOOMLA = '4.0.0';

    public function preflight(string $type, $parent): bool
    {
        if ($type === 'uninstall') {
            return true;
        }

        if (version_compare(PHP_VERSION, self::MINIMUM_PHP, '<')) {
            Factory::getApplication()->enqueueMessage('Oh Dear needs PHP '.self::MINIMUM_PHP.' or newer. This server runs PHP '.PHP_VERSION.'.', 'error');

            return false;
        }

        if (version_compare((new Version())->getShortVersion(), self::MINIMUM_JOOMLA, '<')) {
            Factory::getApplication()->enqueueMessage('Oh Dear needs Joomla '.self::MINIMUM_JOOMLA.' or newer.', 'error');

            return false;
        }

        return true;
    }
}
