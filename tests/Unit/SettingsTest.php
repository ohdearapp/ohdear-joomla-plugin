<?php

use OhDear\Component\OhDear\Administrator\Settings;

function accessToken(array $claims): string
{
    $encode = static fn(array $part) => rtrim(strtr(base64_encode(json_encode($part)), '+/', '-_'), '=');

    return $encode(['alg' => 'RS256']).'.'.$encode($claims).'.signature';
}

test('scopesFromAccessToken reads the scopes claim', function () {
    expect(Settings::scopesFromAccessToken(accessToken(['scopes' => ['mcp:read', 'mcp:write']])))->toBe(['mcp:read', 'mcp:write']);
});

test('scopesFromAccessToken returns null for tokens it cannot read', function () {
    expect(Settings::scopesFromAccessToken(''))->toBeNull();
    expect(Settings::scopesFromAccessToken('not-a-jwt'))->toBeNull();
    expect(Settings::scopesFromAccessToken(accessToken(['sub' => '1'])))->toBeNull();
});
