<?php

declare(strict_types=1);

namespace Okarabudka\AuthModule\Tests;

use Okarabudka\AuthModule\Password\Argon2idPasswordHasher;
use Okarabudka\AuthModule\Password\PasswordHasher;

/**
 * Counts the expensive operations (hash and verify), which is what makes response times comparable.
 */
final class CountingPasswordHasher implements PasswordHasher
{
    public int $expensiveCalls = 0;

    private Argon2idPasswordHasher $inner;

    public function __construct()
    {
        $this->inner = new Argon2idPasswordHasher();
    }

    public function hash(#[\SensitiveParameter] string $password): string
    {
        ++$this->expensiveCalls;

        return $this->inner->hash($password);
    }

    public function verify(#[\SensitiveParameter] string $password, string $hash): bool
    {
        ++$this->expensiveCalls;

        return $this->inner->verify($password, $hash);
    }

    public function needsRehash(string $hash): bool
    {
        return $this->inner->needsRehash($hash);
    }
}
