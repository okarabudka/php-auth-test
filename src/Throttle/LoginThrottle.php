<?php

declare(strict_types=1);

namespace Okarabudka\AuthModule\Throttle;

use Psr\Clock\ClockInterface;

/**
 * Sliding window: after MAX_FAILURES failed logins for the same username from the same IP within WINDOW_SECONDS,
 * further attempts are refused until the oldest of those failures leaves the window.
 */
final readonly class LoginThrottle
{
    public const int MAX_FAILURES = 5;
    public const int WINDOW_SECONDS = 900;

    public function __construct(
        private LoginAttemptRepository $attempts,
        private ClockInterface $clock,
    ) {}

    /**
     * @return int seconds until the next attempt is allowed, 0 if it is allowed now
     */
    public function retryAfter(string $username, string $clientIp): int
    {
        $now = $this->now();
        $failures = $this->attempts->recent(self::key($username, $clientIp), $now - self::WINDOW_SECONDS, self::MAX_FAILURES);
        if (count($failures) < self::MAX_FAILURES) {
            return 0;
        }

        return max(1, $failures[self::MAX_FAILURES - 1] + self::WINDOW_SECONDS - $now);
    }

    public function registerFailure(string $username, string $clientIp): void
    {
        $now = $this->now();
        $this->attempts->add(self::key($username, $clientIp), $now);
        $this->attempts->deleteOlderThan($now - self::WINDOW_SECONDS);
    }

    public function clear(string $username, string $clientIp): void
    {
        $this->attempts->clear(self::key($username, $clientIp));
    }

    private static function key(string $username, string $clientIp): string
    {
        return hash('sha256', mb_strtolower($username) . "\0" . $clientIp);
    }

    private function now(): int
    {
        return $this->clock->now()->getTimestamp();
    }
}
