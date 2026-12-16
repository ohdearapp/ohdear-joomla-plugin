<?php

/**
 * @copyright   (C) 2026 Oh Dear
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

namespace OhDear\Component\OhDear\Administrator;

use Joomla\Database\QueryInterface;

defined('_JEXEC') or exit;

/**
 * Finds the article or Custom module that holds a broken link, so the broken links page can offer Unlink and Edit.
 *
 * Oh Dear reports the page a link was found on, but in Joomla that page is put together from an article and the
 * modules around it, and the URL does not say which one holds the link. So the content of every article and
 * Custom module is searched. A location is only offered when exactly one of them holds the link, so nothing is
 * edited by guesswork.
 */
final class BrokenLinkLocator
{
    public const TYPE_ARTICLE = 'article';

    public const TYPE_MODULE = 'module';

    private const SEARCH_LIMIT = 20;

    private LinkRewriter $links;

    /** @var array<string, array{type: string, id: int, label: string, shared: bool, isButton: bool, elsewhere: bool}|null> */
    private array $cache = [];

    public function __construct(?LinkRewriter $links = null)
    {
        $this->links = $links ?? new LinkRewriter();
    }

    /**
     * @return array{type: string, id: int, label: string, shared: bool, isButton: bool, elsewhere: bool}|null
     */
    public function locate(string $foundOnUrl, string $brokenUrl): ?array
    {
        if ($brokenUrl === '') {
            return null;
        }

        if (! array_key_exists($brokenUrl, $this->cache)) {
            $matches = array_merge($this->findInArticles($brokenUrl), $this->findInModules($brokenUrl));
            $this->cache[$brokenUrl] = count($matches) === 1 ? $matches[0] : null;
        }

        return $this->cache[$brokenUrl];
    }

    /**
     * @return list<array{type: string, id: int, label: string, shared: bool, isButton: bool, elsewhere: bool}>
     */
    private function findInArticles(string $brokenUrl): array
    {
        $db = Store::db();
        $query = Store::query($db)
            ->select($db->quoteName(['id', 'title', 'introtext', 'fulltext', 'created_by']))
            ->from($db->quoteName('#__content'))
            ->where($db->quoteName('state').' IN (0, 1, 2)')
            ->setLimit(self::SEARCH_LIMIT);
        $this->whereContains($query, ['introtext', 'fulltext'], $brokenUrl);

        $matches = [];
        foreach ($db->setQuery($query)->loadObjectList() ?: [] as $article) {
            $id = (int) $article->id;
            $html = $article->introtext.$article->fulltext;
            if (! $this->links->contains($html, $brokenUrl) || ! self::canEditArticle($id, (int) $article->created_by)) {
                continue;
            }

            $title = trim((string) $article->title);
            $matches[] = self::target(self::TYPE_ARTICLE, $id, 'the '.($title !== '' ? '“'.$title.'” ' : '').'article', false);
        }

        return $matches;
    }

    /**
     * Only Custom modules hold their own HTML; links in menus and other modules come from elsewhere.
     *
     * @return list<array{type: string, id: int, label: string, shared: bool, isButton: bool, elsewhere: bool}>
     */
    private function findInModules(string $brokenUrl): array
    {
        $db = Store::db();
        $query = Store::query($db)
            ->select($db->quoteName(['id', 'title', 'content']))
            ->from($db->quoteName('#__modules'))
            ->where($db->quoteName('module').' = '.$db->quote('mod_custom'))
            ->where($db->quoteName('client_id').' = 0')
            ->where($db->quoteName('published').' IN (0, 1)')
            ->setLimit(self::SEARCH_LIMIT);
        $this->whereContains($query, ['content'], $brokenUrl);

        $matches = [];
        foreach ($db->setQuery($query)->loadObjectList() ?: [] as $module) {
            $id = (int) $module->id;
            if (! $this->links->contains((string) $module->content, $brokenUrl) || ! self::canEditModule($id)) {
                continue;
            }

            $title = trim((string) $module->title);
            $matches[] = self::target(self::TYPE_MODULE, $id, 'the '.($title !== '' ? '“'.$title.'” ' : '').'module', true);
        }

        return $matches;
    }

    /**
     * @param  QueryInterface  $query
     * @param  list<string>  $columns
     */
    private function whereContains($query, array $columns, string $url): void
    {
        $db = Store::db();
        $conditions = [];
        foreach ($this->links->searchNeedles($url) as $needle) {
            $like = $db->quote('%'.$db->escape($needle, true).'%', false);
            foreach ($columns as $column) {
                $conditions[] = $db->quoteName($column).' LIKE '.$like;
            }
        }

        $query->where('('.implode(' OR ', $conditions).')');
    }

    public static function canEditArticle(int $id, int $createdBy): bool
    {
        $asset = 'com_content.article.'.$id;
        if (Request::can('core.edit', $asset)) {
            return true;
        }

        return Request::can('core.edit.own', $asset) && $createdBy > 0 && $createdBy === (int) Request::user()->id;
    }

    public static function canEditModule(int $id): bool
    {
        return Request::can('core.edit', 'com_modules.module.'.$id);
    }

    /**
     * $shared is true for a module, which shows on every page it is assigned to. $elsewhere is always true: the
     * page Oh Dear names does not tell which article or module holds the link, so the page says where it is.
     *
     * @return array{type: string, id: int, label: string, shared: bool, isButton: bool, elsewhere: bool}
     */
    private static function target(string $type, int $id, string $label, bool $shared): array
    {
        return [
            'type' => $type,
            'id' => $id,
            'label' => $label,
            'shared' => $shared,
            'isButton' => false,
            'elsewhere' => true,
        ];
    }
}
