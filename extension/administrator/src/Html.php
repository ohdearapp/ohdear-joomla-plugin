<?php

/**
 * @copyright   (C) 2026 Oh Dear
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

namespace OhDear\Component\OhDear\Administrator;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Session\Session;
use Joomla\CMS\Uri\Uri;

defined('_JEXEC') or exit;

/**
 * What the templates need from the CMS: escaping, URLs into the component, the form token and readable
 * durations and sizes. The WordPress plugin's templates called WordPress for these.
 */
final class Html
{
    /**
     * @param  mixed  $value
     */
    public static function e($value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /**
     * An escaped URL for an href or src. Anything that is not http(s), mailto or a relative URL becomes '',
     * so a javascript: URL from a report never reaches the page.
     */
    public static function url(string $url): string
    {
        $url = trim($url);
        if ($url === '') {
            return '';
        }

        $scheme = parse_url($url, PHP_URL_SCHEME);
        if (is_string($scheme) && ! in_array(strtolower($scheme), ['http', 'https', 'mailto'], true)) {
            return '';
        }

        return self::e($url);
    }

    /**
     * A URL to the component's admin page. Relative to /administrator/ unless $absolute.
     *
     * @param  array<string, scalar>  $query
     */
    public static function adminUrl(array $query = [], bool $absolute = false): string
    {
        $path = 'index.php?'.http_build_query(['option' => 'com_ohdear'] + $query);

        return $absolute ? rtrim(Uri::root(), '/').'/administrator/'.$path : $path;
    }

    /**
     * The JSON endpoint the check pages poll, with the form token so it cannot be called across sites.
     */
    public static function statusUrl(): string
    {
        return self::adminUrl(['task' => 'status', 'format' => 'json', Session::getFormToken() => '1']);
    }

    /**
     * Where Oh Dear's application health check reads this site's health.
     */
    public static function healthUrl(): string
    {
        return rtrim(Uri::root(), '/').'/index.php?option=com_ohdear&task=health.show&format=json';
    }

    public static function media(string $path): string
    {
        return Uri::root(true).'/media/com_ohdear/'.ltrim($path, '/');
    }

    public static function token(): string
    {
        return HTMLHelper::_('form.token');
    }

    /**
     * @param  mixed  $value
     */
    public static function absint($value): int
    {
        return abs((int) $value);
    }

    /**
     * "5 mins", "2 hours", "3 weeks": the difference between two times, worded like WordPress's
     * human_time_diff() so both integrations read the same.
     */
    public static function timeDiff(int $from, int $to = 0): string
    {
        $to = $to === 0 ? time() : $to;
        $diff = abs($to - $from);

        $minute = 60;
        $hour = 60 * $minute;
        $day = 24 * $hour;
        $week = 7 * $day;
        $month = 30 * $day;
        $year = 365 * $day;

        if ($diff < $minute) {
            return self::plural(max(1, $diff), 'second');
        }
        if ($diff < $hour) {
            return self::plural(max(1, (int) round($diff / $minute)), 'min');
        }
        if ($diff < $day) {
            return self::plural(max(1, (int) round($diff / $hour)), 'hour');
        }
        if ($diff < $week) {
            return self::plural(max(1, (int) round($diff / $day)), 'day');
        }
        if ($diff < $month) {
            return self::plural(max(1, (int) round($diff / $week)), 'week');
        }
        if ($diff < $year) {
            return self::plural(max(1, (int) round($diff / $month)), 'month');
        }

        return self::plural(max(1, (int) round($diff / $year)), 'year');
    }

    /**
     * "3 GB": bytes in the largest unit they fill, like WordPress's size_format().
     *
     * @param  int|float  $bytes
     */
    public static function sizeFormat($bytes): string
    {
        $units = ['TB' => 1024 ** 4, 'GB' => 1024 ** 3, 'MB' => 1024 ** 2, 'KB' => 1024, 'B' => 1];
        foreach ($units as $unit => $magnitude) {
            if ((float) $bytes >= $magnitude) {
                return number_format((float) $bytes / $magnitude, 0).' '.$unit;
            }
        }

        return '0 B';
    }

    private static function plural(int $count, string $noun): string
    {
        return $count.' '.$noun.($count === 1 ? '' : 's');
    }
}
