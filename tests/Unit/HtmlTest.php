<?php

use OhDear\Component\OhDear\Administrator\Html;

test('timeDiff words a duration like WordPress does', function (int $seconds, string $expected) {
    $now = 1_800_000_000;

    expect(Html::timeDiff($now - $seconds, $now))->toBe($expected);
})->with([
    [0, '1 second'],
    [30, '30 seconds'],
    [90, '2 mins'],
    [3600, '1 hour'],
    [5 * 3600, '5 hours'],
    [86400, '1 day'],
    [8 * 86400, '1 week'],
    [90 * 86400, '3 months'],
    [400 * 86400, '1 year'],
]);

test('sizeFormat uses the largest unit the size fills', function ($bytes, string $expected) {
    expect(Html::sizeFormat($bytes))->toBe($expected);
})->with([
    [0, '0 B'],
    [512, '512 B'],
    [2048, '2 KB'],
    [100 * 1024 ** 2, '100 MB'],
    [12.4 * 1024 ** 3, '12 GB'],
]);

test('url escapes web links and drops other schemes', function () {
    expect(Html::url('https://example.com/?a=1&b="2"'))->toBe('https://example.com/?a=1&amp;b=&quot;2&quot;');
    expect(Html::url('index.php?option=com_ohdear'))->toBe('index.php?option=com_ohdear');
    expect(Html::url('javascript:alert(1)'))->toBe('');
    expect(Html::url('data:text/html,hi'))->toBe('');
});
