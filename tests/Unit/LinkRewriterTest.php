<?php

use OhDear\Component\OhDear\Administrator\LinkRewriter;

beforeEach(function () {
    $this->links = new LinkRewriter('https://example.com/');
});

test('finds a link by its absolute URL or the relative spellings Joomla editors save', function (string $href) {
    expect($this->links->contains('<p><a href="'.$href.'">Old</a></p>', 'https://example.com/old-page?a=1&b=2'))->toBeTrue();
})->with([
    'absolute' => ['https://example.com/old-page?a=1&amp;b=2'],
    'root relative' => ['/old-page?a=1&b=2'],
    'site relative' => ['old-page?a=1&amp;b=2'],
    'protocol relative' => ['//example.com/old-page?a=1&b=2'],
]);

test('finds links whose href is single quoted or unquoted', function () {
    expect($this->links->contains("<a class='x' href='/old-page'>Old</a>", 'https://example.com/old-page'))->toBeTrue();
    expect($this->links->contains('<a href=/old-page>Old</a>', 'https://example.com/old-page'))->toBeTrue();
});

test('does not match other links or anchors', function () {
    $html = '<a href="https://example.com/old-page-2">x</a><a href="#old-page">y</a><a name="old-page">z</a>';

    expect($this->links->contains($html, 'https://example.com/old-page'))->toBeFalse();
});

test('unlink keeps the link text and formatting and leaves the rest of the content alone', function () {
    $html = "<p>See <a class=\"x\" href=\"/old\"><strong>this</strong> page</a>, and <a href=\"/keep\">that</a>.</p>\n<br>";

    expect($this->links->unlink($html, 'https://example.com/old', ''))
        ->toBe(["<p>See <strong>this</strong> page, and <a href=\"/keep\">that</a>.</p>\n<br>", 1]);
});

test('only changes the link whose text matches when a link text is given', function () {
    $html = '<a href="/old">First</a> <a href="/old">Second</a>';

    expect($this->links->unlink($html, 'https://example.com/old', 'Second'))
        ->toBe(['<a href="/old">First</a> Second', 1]);
});

test('replaceUrl changes only the href and escapes the new URL', function () {
    $html = '<a href="/old" title="/old">/old</a>';

    expect($this->links->replaceUrl($html, 'https://example.com/old', '', 'https://example.com/new?a=1&b=$1'))
        ->toBe(['<a href="https://example.com/new?a=1&amp;b=$1" title="/old">/old</a>', 1]);
});

test('reports no change when the link is not there', function () {
    expect($this->links->unlink('<p>No links</p>', 'https://example.com/old', ''))->toBe(['<p>No links</p>', 0]);
});

test('searchNeedles covers the spellings a LIKE search must find', function () {
    expect($this->links->searchNeedles('https://example.com/old?a=1&b=2'))->toBe([
        'https://example.com/old?a=1&b=2',
        'https://example.com/old?a=1&amp;b=2',
        'old?a=1&b=2',
        'old?a=1&amp;b=2',
        '/old?a=1&b=2',
    ]);
});
