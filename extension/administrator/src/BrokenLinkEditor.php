<?php

/**
 * @copyright   (C) 2026 Oh Dear
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

namespace OhDear\Component\OhDear\Administrator;

use Joomla\CMS\Cache\CacheControllerFactoryInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\CMS\Table\Content;
use Joomla\CMS\Table\Module;
use Throwable;

defined('_JEXEC') or exit;

/**
 * Edits, unlinks, or ignores broken links found in articles and Custom modules.
 */
final class BrokenLinkEditor
{
    private LinkRewriter $links;

    public function __construct(
        private Settings $settings,
        ?LinkRewriter $links = null,
    ) {
        $this->links = $links ?? new LinkRewriter();
    }

    public function handleUnlinkLink(): void
    {
        [$type, $id, $crawledUrl, $linkText] = $this->target();

        if ($id <= 0 || $crawledUrl === '') {
            $this->redirectBrokenLinks('unlink_invalid');

            return;
        }

        $ok = $this->rewrite($type, $id, function (string $html) use ($crawledUrl, $linkText) {
            return $this->links->unlink($html, $crawledUrl, $linkText);
        });

        $this->redirectBrokenLinks($ok ? 'unlink_ok' : 'unlink_fail');
    }

    public function handleEditLink(): void
    {
        [$type, $id, $crawledUrl, $linkText] = $this->target();
        $newUrl = self::cleanUrl(Request::post('replacement_url', 'raw'));

        if ($id <= 0 || $crawledUrl === '' || $newUrl === '') {
            $this->redirectBrokenLinks('edit_invalid');

            return;
        }

        $ok = $this->rewrite($type, $id, function (string $html) use ($crawledUrl, $linkText, $newUrl) {
            return $this->links->replaceUrl($html, $crawledUrl, $linkText, $newUrl);
        });

        $this->redirectBrokenLinks($ok ? 'edit_ok' : 'edit_fail');
    }

    public function handleIgnoreUrl(): void
    {
        if (! Request::can('core.manage')) {
            Request::deny();
        }

        $ignoreUrl = self::cleanUrl(Request::post('ignore_url', 'raw'));
        if ($ignoreUrl === '') {
            $this->redirectBrokenLinks('ignore_invalid');

            return;
        }

        $client = $this->settings->createApiClient();
        $monitorId = $this->settings->getMonitorId();

        if (! $client || ! $monitorId) {
            $this->redirectBrokenLinks('ignore_conf');

            return;
        }

        $result = $client->post(
            'monitors/'.$monitorId.'/add-to-broken-links-whitelist',
            ['whitelistUrl' => $ignoreUrl],
        );

        if ($result['error'] !== null) {
            $this->redirectBrokenLinks(match ($result['error']['type'] ?? '') {
                'missing_scope' => 'ignore_readonly',
                'no_permission' => 'ignore_no_permission',
                default => 'ignore_fail',
            });

            return;
        }

        $this->redirectBrokenLinks('ignore_ok');
    }

    /**
     * @return array{0: string, 1: int, 2: string, 3: string}
     */
    private function target(): array
    {
        $type = Request::post('target_type', 'cmd');

        return [
            in_array($type, [BrokenLinkLocator::TYPE_ARTICLE, BrokenLinkLocator::TYPE_MODULE], true) ? $type : '',
            Request::postInt('target_id'),
            self::cleanUrl(Request::post('crawled_url', 'raw')),
            Request::post('link_text'),
        ];
    }

    /**
     * Saves the article or module through Joomla's own table, so its checks run. For an article with versions
     * turned on, Joomla keeps a version that can be restored.
     *
     * @param  callable(string): array{0: string, 1: int}  $rewrite
     */
    private function rewrite(string $type, int $id, callable $rewrite): bool
    {
        try {
            $db = Store::db();
            $userId = (int) Request::user()->id;
            PluginHelper::importPlugin('behaviour');

            if ($type === BrokenLinkLocator::TYPE_ARTICLE) {
                $table = new Content($db);
                if (! $table->load($id) || ! BrokenLinkLocator::canEditArticle($id, (int) $table->created_by)) {
                    return false;
                }
                if (self::isCheckedOutByAnotherUser($table->checked_out, $userId)) {
                    return false;
                }

                [$introtext, $introMatches] = $rewrite((string) $table->introtext);
                [$fulltext, $fullMatches] = $rewrite((string) $table->fulltext);
                if ($introMatches + $fullMatches === 0) {
                    return false;
                }

                $table->introtext = $introtext;
                $table->fulltext = $fulltext;
                $saved = $table->store();
                if ($saved) {
                    self::saveArticleVersion($id);
                }
                self::cleanCache('com_content');

                return $saved;
            }

            if ($type === BrokenLinkLocator::TYPE_MODULE) {
                $table = new Module($db);
                if (! $table->load($id) || $table->module !== 'mod_custom' || ! BrokenLinkLocator::canEditModule($id)) {
                    return false;
                }
                if (self::isCheckedOutByAnotherUser($table->checked_out, $userId)) {
                    return false;
                }

                [$content, $matches] = $rewrite((string) $table->content);
                if ($matches === 0) {
                    return false;
                }

                $table->content = $content;
                $saved = $table->store();
                self::cleanCache('com_modules');

                return $saved;
            }
        } catch (Throwable $e) {
            Log::error('Broken link change failed: '.$e->getMessage());
        }

        return false;
    }

    /**
     * Joomla 4 and 5 store an article version when its table is saved. Joomla 6 moved that into the article model,
     * so there the model is asked for it. saveHistory() checks whether versions are on for articles.
     */
    private static function saveArticleVersion(int $id): void
    {
        try {
            $model = Factory::getApplication()
                ->bootComponent('com_content')
                ->getMVCFactory()
                ->createModel('Article', 'Administrator', ['ignore_request' => true]);
            if (! is_object($model) || ! method_exists($model, 'saveHistory')) {
                return;
            }

            $model->setState('article.id', $id);
            $model->saveHistory([], 'com_content.article');
        } catch (Throwable $e) {
            Log::error('Could not save an article version: '.$e->getMessage());
        }
    }

    /**
     * @param  mixed  $checkedOut
     */
    private static function isCheckedOutByAnotherUser($checkedOut, int $userId): bool
    {
        $checkedOut = (int) $checkedOut;

        return $checkedOut > 0 && $checkedOut !== $userId;
    }

    /**
     * Cached pages would still show the old link, and Oh Dear's next crawl would report it again.
     */
    private static function cleanCache(string $group): void
    {
        try {
            $factory = Factory::getContainer()->get(CacheControllerFactoryInterface::class);
            foreach ([$group, 'page'] as $cacheGroup) {
                $factory->createCacheController('callback', ['defaultgroup' => $cacheGroup])->clean($cacheGroup);
            }
        } catch (Throwable $e) {
            Log::error('Could not clear the cache after a link change: '.$e->getMessage());
        }
    }

    private static function cleanUrl(string $url): string
    {
        $url = trim($url);
        $scheme = parse_url($url, PHP_URL_SCHEME);
        if ($url === '' || (is_string($scheme) && ! in_array(strtolower($scheme), ['http', 'https', 'mailto'], true))) {
            return '';
        }

        return $url;
    }

    private function redirectBrokenLinks(string $status): void
    {
        Request::redirect(['tab' => 'broken-links', 'act' => $status]);
    }
}
