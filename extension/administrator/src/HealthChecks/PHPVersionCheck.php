<?php

namespace OhDear\Component\OhDear\Administrator\HealthChecks;

defined('_JEXEC') or exit;

class PHPVersionCheck implements HealthCheckInterface
{
    use HealthCheckResult;

    public function name(): string
    {
        return 'PHPVersion';
    }

    public function label(): string
    {
        return 'PHP Version';
    }

    public function run(): array
    {
        $version = PHP_VERSION;
        $ok = version_compare($version, '8.2', '>=');

        return $this->buildResult(
            $ok ? 'ok' : 'warning',
            "Running PHP $version",
            $version
        );
    }
}
