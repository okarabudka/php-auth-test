<?php

declare(strict_types=1);

namespace Okarabudka\AuthModule\Tests;

use Okarabudka\AuthModule\UsernameTaken;
use Okarabudka\AuthModule\UserRepository;
use PHPUnit\Framework\TestCase;

final class UserRepositoryTest extends TestCase
{
    private UserRepository $users;

    protected function setUp(): void
    {
        $this->users = new UserRepository(TestDatabase::create());
    }

    public function testAddsAndFindsAUser(): void
    {
        $added = $this->users->add('alice', 'hash', 'salt');
        $found = $this->users->findByUsername('alice');

        self::assertNotNull($found);
        self::assertSame($added->id, $found->id);
        self::assertSame('hash', $found->passwordHash);
        self::assertSame('salt', $found->legacySalt);
    }

    public function testUpdatingTheHashClearsTheLegacySalt(): void
    {
        $user = $this->users->add('alice', 'legacy-hash', 'salt');

        $this->users->updatePasswordHash($user->id, 'modern-hash');

        $found = $this->users->findByUsername('alice');
        self::assertSame('modern-hash', $found?->passwordHash);
        self::assertNull($found->legacySalt);
    }

    public function testReturnsNullForAnUnknownUsername(): void
    {
        self::assertNull($this->users->findByUsername('nobody'));
    }

    public function testRejectsADuplicateUsername(): void
    {
        $this->users->add('alice', 'hash', 'salt');

        $this->expectException(UsernameTaken::class);
        $this->users->add('alice', 'other', 'salt');
    }
}
