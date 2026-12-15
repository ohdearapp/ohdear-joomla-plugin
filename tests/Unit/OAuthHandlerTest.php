<?php

use OhDear\Component\OhDear\Administrator\OAuthHandler;

test('pickMonitorForSite matches host ignoring www and case', function () {
    $monitors = [
        ['id' => 1, 'url' => 'https://shop.example.com'],
        ['id' => 2, 'url' => 'https://WWW.Example.com/blog'],
    ];

    expect(OAuthHandler::pickMonitorForSite($monitors, 'https://example.com'))->toBe(2);
});

test('pickMonitorForSite falls back to the only monitor on the connection', function () {
    expect(OAuthHandler::pickMonitorForSite([['id' => 9, 'url' => 'https://elsewhere.test']], 'https://example.com'))->toBe(9);
});

test('pickMonitorForSite returns 0 when several monitors and none match', function () {
    $monitors = [['id' => 1, 'url' => 'https://a.test'], ['id' => 2, 'url' => 'https://b.test']];

    expect(OAuthHandler::pickMonitorForSite($monitors, 'https://example.com'))->toBe(0);
});
