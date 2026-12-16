<?php

/**
 * @copyright   (C) 2026 Oh Dear
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

namespace OhDear\Component\OhDear\Administrator;

use Joomla\CMS\Application\CMSApplicationInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Session\Session;
use Joomla\CMS\User\User;
use Joomla\Input\Input;
use Joomla\Session\SessionInterface;

defined('_JEXEC') or exit;

/**
 * The current request, user and redirects, in one place that works on Joomla 4, 5 and 6.
 */
final class Request
{
    public static function app(): CMSApplicationInterface
    {
        return Factory::getApplication();
    }

    /**
     * Joomla 4.0 only has the public $input property; later versions add getInput() and deprecate the property.
     */
    public static function input(): Input
    {
        $app = self::app();

        return method_exists($app, 'getInput') ? $app->getInput() : $app->input;
    }

    public static function user(): User
    {
        return self::app()->getIdentity() ?? new User();
    }

    public static function can(string $action, string $asset = 'com_ohdear'): bool
    {
        return (bool) self::user()->authorise($action, $asset);
    }

    public static function isPost(): bool
    {
        return strtoupper((string) self::input()->getMethod()) === 'POST';
    }

    public static function post(string $name, string $filter = 'string'): string
    {
        return trim((string) self::input()->post->get($name, '', $filter));
    }

    public static function postInt(string $name): int
    {
        return abs((int) self::input()->post->getInt($name, 0));
    }

    /**
     * @return list<string>
     */
    public static function postList(string $name): array
    {
        $values = self::input()->post->get($name, [], 'array');

        return array_values(array_map('strval', is_array($values) ? array_filter($values, 'is_scalar') : []));
    }

    public static function has(string $name): bool
    {
        return self::input()->post->get($name, null, 'raw') !== null;
    }

    /**
     * A status word or flag from the page URL, such as `recheck=ok`, for showing a notice. Read-only: every request
     * that changes something checks the form token.
     */
    public static function queryKey(string $name): string
    {
        $value = self::input()->get->get($name, '', 'raw');
        if (! is_string($value)) {
            return '';
        }

        return (string) preg_replace('/[^a-z0-9_\-]/', '', strtolower($value));
    }

    public static function queryString(string $name): string
    {
        $value = self::input()->get->get($name, '', 'raw');

        return is_string($value) ? trim($value) : '';
    }

    public static function checkToken(string $method = 'post'): bool
    {
        return Session::checkToken($method);
    }

    public static function session(): SessionInterface
    {
        return self::app()->getSession();
    }

    /**
     * @param  array<string, scalar>  $query
     */
    public static function redirect(array $query = []): void
    {
        self::app()->redirect(Html::adminUrl($query, true));
    }

    public static function deny(): void
    {
        throw new \RuntimeException('You do not have permission to perform this action.', 403);
    }
}
