<?php

/**
 * @copyright   (C) 2026 Oh Dear
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

namespace OhDear\Component\OhDear\Administrator;

use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Joomla\Database\QueryInterface;

defined('_JEXEC') or exit;

/**
 * The extension's own key-value store, in the #__ohdear_options table. It does what wp_options and transients do
 * in the WordPress plugin. The values live outside the component's params because saving the component's Options
 * screen replaces all of its params, which would drop the OAuth tokens.
 */
final class Store
{
    private const TABLE = '#__ohdear_options';

    /** @var array<string, array{value: mixed, expires_at: ?int}>|null */
    private static ?array $loaded = null;

    /**
     * @param  mixed  $default
     * @return mixed
     */
    public static function get(string $name, $default = null)
    {
        $rows = self::load();
        if (! array_key_exists($name, $rows)) {
            return $default;
        }

        $expiresAt = $rows[$name]['expires_at'];
        if ($expiresAt !== null && $expiresAt <= time()) {
            self::delete($name);

            return $default;
        }

        return $rows[$name]['value'];
    }

    /**
     * @param  mixed  $value
     * @param  int  $ttl  seconds until the value expires, 0 to keep it
     */
    public static function set(string $name, $value, int $ttl = 0): void
    {
        $db = self::db();
        $expiresAt = $ttl > 0 ? time() + $ttl : null;
        $encoded = (string) json_encode($value);

        self::delete($name);

        $query = self::query($db)
            ->insert($db->quoteName(self::TABLE))
            ->columns($db->quoteName(['name', 'value', 'expires_at']))
            ->values(':name, :value, :expires_at')
            ->bind(':name', $name)
            ->bind(':value', $encoded);

        if ($expiresAt === null) {
            $query->bind(':expires_at', $expiresAt, ParameterType::NULL);
        } else {
            $query->bind(':expires_at', $expiresAt, ParameterType::INTEGER);
        }

        $db->setQuery($query)->execute();

        self::$loaded[$name] = ['value' => $value, 'expires_at' => $expiresAt];
    }

    public static function delete(string $name): void
    {
        $db = self::db();
        $query = self::query($db)
            ->delete($db->quoteName(self::TABLE))
            ->where($db->quoteName('name').' = :name')
            ->bind(':name', $name);
        $db->setQuery($query)->execute();

        if (self::$loaded !== null) {
            unset(self::$loaded[$name]);
        }
    }

    /**
     * @return array<string, array{value: mixed, expires_at: ?int}>
     */
    private static function load(): array
    {
        if (self::$loaded !== null) {
            return self::$loaded;
        }

        $db = self::db();
        $query = self::query($db)
            ->select($db->quoteName(['name', 'value', 'expires_at']))
            ->from($db->quoteName(self::TABLE));
        $rows = $db->setQuery($query)->loadAssocList() ?: [];

        self::$loaded = [];
        foreach ($rows as $row) {
            self::$loaded[(string) $row['name']] = [
                'value' => json_decode((string) $row['value'], true),
                'expires_at' => $row['expires_at'] === null ? null : (int) $row['expires_at'],
            ];
        }

        return self::$loaded;
    }

    public static function db(): DatabaseInterface
    {
        return Factory::getContainer()->get(DatabaseInterface::class);
    }

    /**
     * Joomla 5 added createQuery() and deprecated getQuery(true); Joomla 4 only has getQuery(true).
     */
    public static function query(DatabaseInterface $db): QueryInterface
    {
        return method_exists($db, 'createQuery') ? $db->createQuery() : $db->getQuery(true);
    }
}
