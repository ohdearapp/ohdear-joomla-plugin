<?php

namespace OhDear\Component\OhDear\Administrator\HealthChecks;

use OhDear\Component\OhDear\Administrator\Store;
use Throwable;

defined('_JEXEC') or exit;

class DatabaseCheck implements HealthCheckInterface
{
    use HealthCheckResult;

    public function name(): string
    {
        return 'Database';
    }

    public function label(): string
    {
        return 'Database Connectivity';
    }

    public function run(): array
    {
        try {
            $ok = (string) Store::db()->setQuery('SELECT 1')->loadResult() === '1';

            return $this->buildResult(
                $ok ? 'ok' : 'failed',
                $ok ? 'Database is reachable.' : 'Cannot connect to the database.',
                $ok ? 'Connected' : 'Disconnected'
            );
        } catch (Throwable $e) {
            return $this->buildResult('failed', 'Error checking database: '.$e->getMessage(), 'Error');
        }
    }
}
