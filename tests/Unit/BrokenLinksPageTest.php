<?php

require_once __DIR__.'/../JoomlaStubs.php';

use Joomla\CMS\Factory;
use Joomla\CMS\FakeApplication;
use Joomla\CMS\FakeRedirect;
use Joomla\CMS\Table\Content;
use Joomla\CMS\Table\FakeTable;
use Joomla\CMS\Table\Module;
use Joomla\Input\Input;
use OhDear\Component\OhDear\Administrator\BrokenLinkEditor;
use OhDear\Component\OhDear\Administrator\LinkRewriter;
use OhDear\Component\OhDear\Administrator\Settings;
use OhDear\Component\OhDear\Administrator\View;
use OhDear\Component\OhDear\Administrator\ViewHelpers;

afterEach(function () {
    Factory::$application = null;
    Factory::$database = null;
    FakeTable::$rows = [];
    FakeTable::$stored = [];
});

function renderBrokenLinksPage(string $type, bool $canEdit): DOMXPath
{
    Factory::$application = new FakeApplication();

    ob_start();
    (new View(dirname(__DIR__, 2).'/extension/administrator/templates'))->render('pages/broken-links', [
        'availableChecks' => ['broken_links'],
        'checks' => [],
        'statusClass' => 'ohdear-status--err',
        'statusMessage' => '',
        'canWrite' => true,
        'brokenLinksRaw' => [],
        'brokenLinks' => [[
            'crawled_url' => 'https://example.com/missing',
            'status_code' => 404,
            'link_text' => 'Missing page',
            'found_on_url' => 'https://example.com/about',
            'edit_target' => [
                'type' => $type,
                'id' => 7,
                'label' => 'the “About” '.$type,
                'shared' => $type === 'module',
                'isButton' => false,
                'elsewhere' => true,
                'canEdit' => $canEdit,
            ],
        ]],
    ]);
    $html = (string) ob_get_clean();

    $document = new DOMDocument();
    @$document->loadHTML('<?xml encoding="UTF-8"><body>'.$html.'</body>');

    return new DOMXPath($document);
}

/**
 * @return array<string, string> each locked control's label and its tooltip text
 */
function lockedControls(DOMXPath $page): array
{
    $controls = [];
    foreach ($page->query('//*[@aria-disabled="true"][contains(concat(" ", @class, " "), " ohdear-locked ")]') as $locked) {
        $tooltip = $page->query('//*[@id="'.$locked->getAttribute('aria-describedby').'"][@role="tooltip"]')->item(0);
        $controls[$locked->getAttribute('aria-label')] = trim((string) preg_replace('/\s+/', ' ', $tooltip->textContent));
        expect($page->query('.//button[not(@disabled)]', $locked)->length)->toBe(0);
    }

    return $controls;
}

/**
 * @return list<string>
 */
function postedActions(DOMXPath $page): array
{
    $actions = [];
    foreach ($page->query('//form//input[starts-with(@name, "ohdear_")]') as $field) {
        $actions[] = $field->getAttribute('name');
    }

    return $actions;
}

test('a user who may not edit the article sees Edit URL and Unlink locked, with the reason', function () {
    $page = renderBrokenLinksPage('article', canEdit: false);

    expect(lockedControls($page))->toBe([
        'Edit URL' => 'Not available '.ViewHelpers::EDIT_ARTICLE_DENIED,
        'Unlink' => 'Not available '.ViewHelpers::EDIT_ARTICLE_DENIED,
    ])->and(postedActions($page))->toBe(['ohdear_ignore_url']);
});

test('a user who may not edit the module is told it is the module', function () {
    $page = renderBrokenLinksPage('module', canEdit: false);

    expect(array_unique(lockedControls($page)))->toBe(['Edit URL' => 'Not available '.ViewHelpers::EDIT_MODULE_DENIED]);
});

test('a user who may edit gets working Edit URL and Unlink forms', function () {
    $page = renderBrokenLinksPage('article', canEdit: true);

    expect(lockedControls($page))->toBe([])
        ->and(postedActions($page))->toBe(['ohdear_edit_link', 'ohdear_ignore_url', 'ohdear_unlink_link']);
});

test('the server still refuses a change from a user who may not edit it', function (string $handler, string $type) {
    $link = '<a href="https://example.com/missing">Missing page</a>';
    FakeTable::$rows = [
        Content::class => [7 => ['created_by' => 5, 'introtext' => $link]],
        Module::class => [7 => ['content' => $link]],
    ];
    Factory::$application = new FakeApplication();
    Factory::$application->user->id = 9;
    Factory::$application->input = new Input([
        'target_type' => $type,
        'target_id' => 7,
        'crawled_url' => 'https://example.com/missing',
        'link_text' => 'Missing page',
        'replacement_url' => 'https://example.com/found',
    ]);

    $editor = new BrokenLinkEditor(new Settings(), new LinkRewriter('https://example.com'));

    expect(fn() => $editor->{$handler}())->toThrow(FakeRedirect::class, 'fail')
        ->and(FakeTable::$stored)->toBe([]);
})->with([
    ['handleEditLink', 'article'],
    ['handleUnlinkLink', 'article'],
    ['handleEditLink', 'module'],
    ['handleUnlinkLink', 'module'],
]);
