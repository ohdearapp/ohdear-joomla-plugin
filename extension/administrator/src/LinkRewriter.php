<?php

/**
 * @copyright   (C) 2026 Oh Dear
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

namespace OhDear\Component\OhDear\Administrator;

use Joomla\CMS\Uri\Uri;

defined('_JEXEC') or exit;

/**
 * Finds and changes links in stored HTML. It rewrites only the matching <a> tags and leaves every other byte
 * of the content alone, so the editor gets back exactly what it saved.
 *
 * Joomla's editors often save links relative to the site ("index.php?option=…", "/about", "images/x.pdf"),
 * while Oh Dear reports the absolute URL it crawled, so each href is resolved against the site root first.
 */
final class LinkRewriter
{
    private const ANCHOR = '/<a\b([^>]*)>(.*?)<\/a\s*>/is';

    private const HREF = '/\bhref\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s>"\']+))/i';

    private string $siteRoot;

    public function __construct(?string $siteRoot = null)
    {
        $this->siteRoot = rtrim($siteRoot ?? Uri::root(), '/').'/';
    }

    public function contains(string $html, string $targetUrl): bool
    {
        return $this->rewrite($html, $targetUrl, '', static fn(string $anchor) => $anchor)[1] > 0;
    }

    /**
     * Replace each link to $targetUrl (with $linkText, when given) by what $replace returns for it.
     *
     * @param  callable(string $anchor, string $inner, string $href): string  $replace
     * @return array{0: string, 1: int} the new HTML and how many links changed
     */
    public function rewrite(string $html, string $targetUrl, string $linkText, callable $replace): array
    {
        $matches = 0;
        $updated = preg_replace_callback(self::ANCHOR, function (array $m) use ($targetUrl, $linkText, $replace, &$matches) {
            if (! preg_match(self::HREF, $m[1], $href)) {
                return $m[0];
            }

            $rawHref = $href[1] !== '' ? $href[1] : ($href[2] ?? '').($href[3] ?? '');
            if (! $this->matches(html_entity_decode(trim($rawHref), ENT_QUOTES | ENT_HTML5, 'UTF-8'), $targetUrl)) {
                return $m[0];
            }

            if ($linkText !== '' && trim(html_entity_decode(strip_tags($m[2]), ENT_QUOTES | ENT_HTML5, 'UTF-8')) !== trim($linkText)) {
                return $m[0];
            }

            $matches++;

            return $replace($m[0], $m[2], $href[0]);
        }, $html);

        return [$updated ?? $html, $matches];
    }

    /**
     * Unlinking keeps what the link held, so its text, images and formatting stay in the content.
     *
     * @return array{0: string, 1: int}
     */
    public function unlink(string $html, string $targetUrl, string $linkText): array
    {
        return $this->rewrite($html, $targetUrl, $linkText, static fn(string $anchor, string $inner) => $inner);
    }

    /**
     * @return array{0: string, 1: int}
     */
    public function replaceUrl(string $html, string $targetUrl, string $linkText, string $newUrl): array
    {
        $escaped = htmlspecialchars($newUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        return $this->rewrite($html, $targetUrl, $linkText, static function (string $anchor, string $inner, string $href) use ($escaped) {
            return (string) preg_replace('/'.preg_quote($href, '/').'/', 'href="'.addcslashes($escaped, '\\$').'"', $anchor, 1);
        });
    }

    /**
     * The spellings a link to $url may have in stored content, for a LIKE search before the exact check.
     *
     * @return list<string>
     */
    public function searchNeedles(string $url): array
    {
        $needles = [$url, str_replace('&', '&amp;', $url)];

        if (str_starts_with($url, $this->siteRoot)) {
            $relative = substr($url, strlen($this->siteRoot));
            if ($relative !== '') {
                $needles[] = $relative;
                $needles[] = str_replace('&', '&amp;', $relative);
            }
        }

        $path = parse_url($url, PHP_URL_PATH);
        $query = parse_url($url, PHP_URL_QUERY);
        if ($this->sameHost($url) && is_string($path) && $path !== '' && $path !== '/') {
            $needles[] = $path.(is_string($query) ? '?'.$query : '');
        }

        return array_values(array_unique($needles));
    }

    private function matches(string $href, string $targetUrl): bool
    {
        if ($href === '' || str_starts_with($href, '#')) {
            return false;
        }

        $resolved = $this->resolve($href);

        return $resolved === $targetUrl || rtrim($resolved, '/') === rtrim($targetUrl, '/');
    }

    private function resolve(string $href): string
    {
        if (preg_match('#^[a-z][a-z0-9+.\-]*:#i', $href)) {
            return $href;
        }

        $scheme = (string) (parse_url($this->siteRoot, PHP_URL_SCHEME) ?: 'https');
        if (str_starts_with($href, '//')) {
            return $scheme.':'.$href;
        }

        if (str_starts_with($href, '/')) {
            $host = (string) parse_url($this->siteRoot, PHP_URL_HOST);
            $port = parse_url($this->siteRoot, PHP_URL_PORT);

            return $scheme.'://'.$host.($port ? ':'.$port : '').$href;
        }

        return $this->siteRoot.$href;
    }

    private function sameHost(string $url): bool
    {
        $host = parse_url($url, PHP_URL_HOST);

        return is_string($host) && strcasecmp($host, (string) parse_url($this->siteRoot, PHP_URL_HOST)) === 0;
    }
}
