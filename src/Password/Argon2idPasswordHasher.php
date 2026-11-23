<?php

declare(strict_types=1);

namespace Okarabudka\AuthModule\Password;

/**
 * password_hash() with Argon2id; the algorithm, cost and salt are stored in the hash string itself.
 */
final class Argon2idPasswordHasher implements PasswordHasher
{
    private const string ALGORITHM = PASSWORD_ARGON2ID;

    public function hash(#[\SensitiveParameter] string $password): string
    {
        return password_hash($password, self::ALGORITHM);
    }

    public function verify(#[\SensitiveParameter] string $password, string $hash): bool
    {
        return password_verify($password, $hash);
    }

    public function needsRehash(string $hash): bool
    {
        return password_needs_rehash($hash, self::ALGORITHM);
    }
}
