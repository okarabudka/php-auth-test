<?php

declare(strict_types=1);

namespace Okarabudka\AuthModule\Tests;

use Okarabudka\AuthModule\AuthService;
use Okarabudka\AuthModule\Password\Argon2idPasswordHasher;
use Okarabudka\AuthModule\Password\LegacyPasswordHasher;
use Okarabudka\AuthModule\User;
use Okarabudka\AuthModule\UserRepository;
use PHPUnit\Framework\TestCase;

final class PasswordMigrationTest extends TestCase
{
    // A hash and salt as the 2017 code wrote them for "demo-password".
    private const string LEGACY_SALT = '6b04686ee0330';
    private const string LEGACY_HASH = 'acb664edfafdb707b11f3c60078b9d5e';

    private UserRepository $users;
    private AuthService $auth;

    protected function setUp(): void
    {
        $this->users = new UserRepository(TestDatabase::create());
        $this->auth = new AuthService($this->users, new Argon2idPasswordHasher(), new LegacyPasswordHasher());
    }

    public function testLegacyHashIsReplacedByArgon2idOnTheFirstSuccessfulLogin(): void
    {
        $this->users->add('demo', self::LEGACY_HASH, self::LEGACY_SALT);

        self::assertNotNull($this->auth->authenticate('demo', 'demo-password'));

        $migrated = $this->storedUser('demo');
        self::assertFalse($migrated->hasLegacyPassword());
        self::assertSame('argon2id', password_get_info($migrated->passwordHash)['algoName']);
        self::assertTrue(password_verify('demo-password', $migrated->passwordHash));
    }

    public function testMigratedUserKeepsLoggingInWithTheSamePassword(): void
    {
        $this->users->add('demo', self::LEGACY_HASH, self::LEGACY_SALT);
        $this->auth->authenticate('demo', 'demo-password');
        $hashAfterMigration = $this->storedUser('demo')->passwordHash;

        self::assertNotNull($this->auth->authenticate('demo', 'demo-password'));
        self::assertNull($this->auth->authenticate('demo', 'wrong-password'));
        self::assertSame($hashAfterMigration, $this->storedUser('demo')->passwordHash, 'no rehash once current');
    }

    public function testFailedLoginDoesNotTouchTheLegacyHash(): void
    {
        $this->users->add('demo', self::LEGACY_HASH, self::LEGACY_SALT);

        self::assertNull($this->auth->authenticate('demo', 'wrong-password'));

        $stored = $this->storedUser('demo');
        self::assertSame(self::LEGACY_HASH, $stored->passwordHash);
        self::assertSame(self::LEGACY_SALT, $stored->legacySalt);
    }

    public function testOutdatedModernHashIsRehashed(): void
    {
        $this->users->add('alice', password_hash('secret-password', PASSWORD_BCRYPT));

        self::assertNotNull($this->auth->authenticate('alice', 'secret-password'));

        self::assertSame('argon2id', password_get_info($this->storedUser('alice')->passwordHash)['algoName']);
    }

    public function testNewUsersAreStoredWithArgon2idAndNoLegacySalt(): void
    {
        $this->auth->register('alice', 'secret-password');

        $stored = $this->storedUser('alice');
        self::assertSame('argon2id', password_get_info($stored->passwordHash)['algoName']);
        self::assertNull($stored->legacySalt);
    }

    private function storedUser(string $username): User
    {
        $user = $this->users->findByUsername($username);
        self::assertNotNull($user);

        return $user;
    }
}
