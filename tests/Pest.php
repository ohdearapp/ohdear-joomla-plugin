<?php

// Pest loads this file before the PHPUnit bootstrap, and every extension file exits unless _JEXEC is defined.
defined('_JEXEC') || define('_JEXEC', 1);

use OhDear\Component\OhDear\Administrator\Http;

/**
 * Answers the extension's HTTP calls from a callback, so no test reaches Oh Dear.
 */
class FakeHttp extends Http
{
    /** @var callable */
    private $answer;

    public function __construct(callable $answer)
    {
        $this->answer = $answer;
    }

    public function post(string $url, string $body, array $headers, int $timeout = 15): array
    {
        return ($this->answer)($url, $body, $headers);
    }
}
