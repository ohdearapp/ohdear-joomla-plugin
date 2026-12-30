<?php

require_once __DIR__.'/../JoomlaStubs.php';

use Joomla\CMS\Factory;
use Joomla\CMS\FakeApplication;
use Joomla\CMS\FakeDatabase;
use OhDear\Component\OhDear\Administrator\BrokenLinkLocator;
use OhDear\Component\OhDear\Administrator\LinkRewriter;

const MISSING = 'https://example.com/missing';

/**
 * @param  list<int>  $articleIds  articles that link to MISSING, all written by user 5
 * @param  list<int>  $moduleIds  Custom modules that link to MISSING
 * @param  list<string>  $allowed  "action asset" pairs the user may do
 */
function siteWithLinks(array $articleIds, array $moduleIds, array $allowed): BrokenLinkLocator
{
    $link = '<a href="'.MISSING.'">Missing page</a>';

    Factory::$application = new FakeApplication();
    Factory::$application->user->id = 9;
    Factory::$application->user->allowed = $allowed;
    Factory::$database = new FakeDatabase();
    Factory::$database->tables = [
        '#__content' => array_map(fn($id) => (object) ['id' => $id, 'title' => 'Article '.$id, 'introtext' => $link, 'fulltext' => '', 'created_by' => 5], $articleIds),
        '#__modules' => array_map(fn($id) => (object) ['id' => $id, 'title' => 'Module '.$id, 'content' => $link], $moduleIds),
    ];

    return new BrokenLinkLocator(new LinkRewriter('https://example.com'));
}

afterEach(function () {
    Factory::$application = null;
    Factory::$database = null;
});

test('an article the user may edit is offered', function () {
    $locator = siteWithLinks([3], [], ['core.edit com_content.article.3']);

    expect($locator->locate('', MISSING))->toMatchArray(['type' => 'article', 'id' => 3, 'canEdit' => true]);
});

test('an article the user may not edit is offered locked', function () {
    $locator = siteWithLinks([3], [], []);

    expect($locator->locate('', MISSING))->toMatchArray(['type' => 'article', 'id' => 3, 'canEdit' => false]);
});

test('a module the user may not edit is offered locked', function () {
    $locator = siteWithLinks([], [4], []);

    expect($locator->locate('', MISSING))->toMatchArray(['type' => 'module', 'id' => 4, 'canEdit' => false]);
});

test('core.edit.own does not unlock an article somebody else wrote', function () {
    $locator = siteWithLinks([3], [], ['core.edit.own com_content.article.3']);

    expect($locator->locate('', MISSING))->toMatchArray(['id' => 3, 'canEdit' => false]);
});

test('the one place the user may edit wins over places they may not', function () {
    $locator = siteWithLinks([3], [4], ['core.edit com_modules.module.4']);

    expect($locator->locate('', MISSING))->toMatchArray(['type' => 'module', 'id' => 4, 'canEdit' => true]);
});

test('nothing is offered when the link is in more than one place the user may not edit', function () {
    $locator = siteWithLinks([3], [4], []);

    expect($locator->locate('', MISSING))->toBeNull();
});

test('nothing is offered when the link is in more than one place the user may edit', function () {
    $locator = siteWithLinks([3, 6], [], ['core.edit com_content.article.3', 'core.edit com_content.article.6']);

    expect($locator->locate('', MISSING))->toBeNull();
});
