<?php

declare(strict_types=1);

namespace Okarabudka\AuthModule\Tests\Password;

use Okarabudka\AuthModule\Password\LegacyPasswordHasher;
use PHPUnit\Framework\TestCase;

final class LegacyPasswordHasherTest extends TestCase
{
    // Produced by the original 2017 Auth\User::passwordHash() for "demo-password".
    private const string SALT = '6b04686ee0330';
    private const string HASH = 'acb664edfafdb707b11f3c60078b9d5e';

    public function testReproducesHashesWrittenByThe2017Code(): void
    {
        self::assertSame(self::HASH, (new LegacyPasswordHasher())->hash('demo-password', self::SALT));
    }

    public function testVerifiesOnlyTheRightPassword(): void
    {
        $hasher = new LegacyPasswordHasher();

        self::assertTrue($hasher->verify('demo-password', self::HASH, self::SALT));
        self::assertFalse($hasher->verify('wrong-password', self::HASH, self::SALT));
        self::assertFalse($hasher->verify('demo-password', self::HASH, 'other-salt'));
    }
}
