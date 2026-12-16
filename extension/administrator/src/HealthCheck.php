<?php

/**
 * @copyright   (C) 2026 Oh Dear
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

namespace OhDear\Component\OhDear\Administrator;

use OhDear\Component\OhDear\Administrator\HealthChecks\DatabaseCheck;
use OhDear\Component\OhDear\Administrator\HealthChecks\DiskSpaceCheck;
use OhDear\Component\OhDear\Administrator\HealthChecks\ExtensionUpdatesCheck;
use OhDear\Component\OhDear\Administrator\HealthChecks\HealthCheckInterface;
use OhDear\Component\OhDear\Administrator\HealthChecks\JoomlaVersionCheck;
use OhDear\Component\OhDear\Administrator\HealthChecks\PHPVersionCheck;
use OhDear\Component\OhDear\Administrator\HealthChecks\ScheduledTasksCheck;
use Throwable;

defined('_JEXEC') or exit;

/**
 * The health endpoint Oh Dear's application health check reads: runs the enabled checks and answers in the
 * format Oh Dear expects.
 */
final class HealthCheck
{
    /** @var HealthCheckInterface[] */
    private array $checks = [];

    public function __construct(
        private Settings $settings,
    ) {}

    public static function withDefaultChecks(Settings $settings): self
    {
        $healthCheck = new self($settings);
        $healthCheck->register(new DatabaseCheck());
        $healthCheck->register(new DiskSpaceCheck());
        $healthCheck->register(new ScheduledTasksCheck());
        $healthCheck->register(new PHPVersionCheck());
        $healthCheck->register(new JoomlaVersionCheck());
        $healthCheck->register(new ExtensionUpdatesCheck());

        return $healthCheck;
    }

    public function register(HealthCheckInterface $check): void
    {
        $this->checks[] = $check;
    }

    /**
     * @return array{status: int, body: array<string, mixed>}
     */
    public function handleRequest(?string $givenSecret): array
    {
        try {
            // The results describe the server, so they are only shown to a caller that sends the saved secret.
            // With no secret saved, the endpoint answers nobody.
            $secret = $this->settings->getHealthCheckSecret();
            if ($secret === '') {
                return self::error(401, 'not_configured', 'Set a health check secret in the Oh Dear extension settings first.');
            }

            if (! is_string($givenSecret) || ! hash_equals($secret, $givenSecret)) {
                return self::error(401, 'unauthorized', 'Invalid secret');
            }

            $enabledChecks = $this->settings->getEnabledHealthChecks();
            $results = [];

            foreach ($this->checks as $check) {
                if (in_array($check->name(), $enabledChecks, true)) {
                    $results[] = $check->run();
                }
            }

            return ['status' => 200, 'body' => [
                'finishedAt' => time(),
                'checkResults' => $results,
            ]];
        } catch (Throwable $e) {
            return self::error(500, 'server_error', 'An unexpected error occurred during the health check.');
        }
    }

    /**
     * @return array{status: int, body: array<string, mixed>}
     */
    private static function error(int $status, string $code, string $message): array
    {
        return ['status' => $status, 'body' => ['code' => $code, 'message' => $message]];
    }
}
