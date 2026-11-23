<?php

declare(strict_types=1);

namespace Okarabudka\AuthModule\Password;

/**
 * The 2017 scheme: nested MD5/SHA-1 rounds with a uniqid() salt.
 */
final class LegacyPasswordHasher
{
    private const int ITERATIONS = 10;

    public function hash(#[\SensitiveParameter] string $password, string $salt): string
    {
        $hash = md5(md5($password . md5(sha1($salt))));

        for ($i = 0; $i < self::ITERATIONS; ++$i) {
            $hash = md5(md5(sha1($hash)));
        }

        return $hash;
    }

    public function verify(#[\SensitiveParameter] string $password, string $hash, string $salt): bool
    {
        return hash_equals($hash, $this->hash($password, $salt));
    }
}
