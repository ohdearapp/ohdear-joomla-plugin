<?php

use OhDear\Component\OhDear\Administrator\HealthCheck;
use OhDear\Component\OhDear\Administrator\HealthChecks\HealthCheckInterface;
use OhDear\Component\OhDear\Administrator\HealthChecks\HealthCheckResult;
use OhDear\Component\OhDear\Administrator\Settings;

function healthSettings(string $secret, array $enabled = ['Passing', 'Failing']): Settings
{
    return new class($secret, $enabled) extends Settings
    {
        public function __construct(private string $secret, private array $enabled) {}

        public function getHealthCheckSecret(): string
        {
            return $this->secret;
        }

        public function getEnabledHealthChecks(): array
        {
            return $this->enabled;
        }
    };
}

function fakeCheck(string $name, string $status): HealthCheckInterface
{
    return new class($name, $status) implements HealthCheckInterface
    {
        use HealthCheckResult;

        public function __construct(private string $checkName, private string $status) {}

        public function name(): string
        {
            return $this->checkName;
        }

        public function label(): string
        {
            return $this->checkName.' label';
        }

        public function run(): array
        {
            if ($this->status === 'throw') {
                throw new RuntimeException('boom');
            }

            return $this->buildResult($this->status, $this->checkName.' message', $this->checkName.' summary');
        }
    };
}

function healthEndpoint(Settings $settings): HealthCheck
{
    $healthCheck = new HealthCheck($settings);
    $healthCheck->register(fakeCheck('Passing', 'ok'));
    $healthCheck->register(fakeCheck('Failing', 'failed'));

    return $healthCheck;
}

test('refuses every request while no secret is saved', function () {
    expect(healthEndpoint(healthSettings(''))->handleRequest('anything'))
        ->toMatchArray(['status' => 401, 'body' => ['code' => 'not_configured', 'message' => 'Set a health check secret in the Oh Dear extension settings first.']]);
});

test('rejects a wrong or missing secret', function (?string $given) {
    expect(healthEndpoint(healthSettings('s3cret'))->handleRequest($given)['status'])->toBe(401);
})->with(['wrong' => ['nope'], 'missing' => [null]]);

test('still checks a saved secret of "0"', function () {
    expect(healthEndpoint(healthSettings('0'))->handleRequest('1')['status'])->toBe(401);
    expect(healthEndpoint(healthSettings('0'))->handleRequest('0')['status'])->toBe(200);
});

test('answers with the enabled checks in the format Oh Dear reads', function () {
    $result = healthEndpoint(healthSettings('s3cret', ['Failing']))->handleRequest('s3cret');

    expect($result['status'])->toBe(200);
    expect($result['body']['finishedAt'])->toBeInt();
    expect($result['body']['checkResults'])->toBe([[
        'name' => 'Failing',
        'label' => 'Failing label',
        'status' => 'failed',
        'notificationMessage' => 'Failing message',
        'shortSummary' => 'Failing summary',
        'meta' => [],
    ]]);
});

test('answers 500 without details when a check throws', function () {
    $healthCheck = new HealthCheck(healthSettings('s3cret', ['Broken']));
    $healthCheck->register(fakeCheck('Broken', 'throw'));

    expect($healthCheck->handleRequest('s3cret'))
        ->toBe(['status' => 500, 'body' => ['code' => 'server_error', 'message' => 'An unexpected error occurred during the health check.']]);
});
