<?php

declare(strict_types=1);

namespace Okarabudka\AuthModule\Tests\Throttle;

use Okarabudka\AuthModule\Tests\FrozenClock;
use Okarabudka\AuthModule\Tests\TestDatabase;
use Okarabudka\AuthModule\Throttle\LoginAttemptRepository;
use Okarabudka\AuthModule\Throttle\LoginThrottle;
use PHPUnit\Framework\TestCase;

final class LoginThrottleTest extends TestCase
{
    private const string IP = '203.0.113.7';

    private FrozenClock $clock;
    private LoginThrottle $throttle;

    protected function setUp(): void
    {
        $this->clock = new FrozenClock();
        $this->throttle = new LoginThrottle(new LoginAttemptRepository(TestDatabase::create()), $this->clock);
    }

    public function testAllowsAttemptsBelowTheLimit(): void
    {
        $this->recordFailures(LoginThrottle::MAX_FAILURES - 1);

        self::assertSame(0, $this->throttle->retryAfter('alice', self::IP));
    }

    public function testLocksOutUntilTheOldestFailureLeavesTheWindow(): void
    {
        $this->recordFailures(1);
        $this->clock->advance(60);
        $this->recordFailures(LoginThrottle::MAX_FAILURES - 1);

        self::assertSame(LoginThrottle::WINDOW_SECONDS - 60, $this->throttle->retryAfter('alice', self::IP));

        $this->clock->advance(LoginThrottle::WINDOW_SECONDS - 60);
        self::assertSame(0, $this->throttle->retryAfter('alice', self::IP));
    }

    public function testCountsPerUsernameAndIpWithCaseInsensitiveUsername(): void
    {
        $this->recordFailures(LoginThrottle::MAX_FAILURES, 'Alice');

        self::assertGreaterThan(0, $this->throttle->retryAfter('alice', self::IP));
        self::assertSame(0, $this->throttle->retryAfter('bob', self::IP));
        self::assertSame(0, $this->throttle->retryAfter('alice', '198.51.100.1'));
    }

    public function testSuccessfulLoginClearsTheCounter(): void
    {
        $this->recordFailures(LoginThrottle::MAX_FAILURES - 1);

        $this->throttle->clear('alice', self::IP);
        $this->recordFailures(LoginThrottle::MAX_FAILURES - 1);

        self::assertSame(0, $this->throttle->retryAfter('alice', self::IP));
    }

    private function recordFailures(int $times, string $username = 'alice'): void
    {
        for ($i = 0; $i < $times; ++$i) {
            $this->throttle->registerFailure($username, self::IP);
        }
    }
}
