<?php

declare(strict_types=1);

namespace Okarabudka\AuthModule\Tests;

use Okarabudka\AuthModule\AuthService;
use Okarabudka\AuthModule\Password\Argon2idPasswordHasher;
use Okarabudka\AuthModule\Password\LegacyPasswordHasher;
use Okarabudka\AuthModule\UsernameTaken;
use Okarabudka\AuthModule\UserRepository;
use PHPUnit\Framework\TestCase;

final class AuthServiceTest extends TestCase
{
    private AuthService $auth;

    protected function setUp(): void
    {
        $this->auth = new AuthService(new UserRepository(TestDatabase::create()), new Argon2idPasswordHasher(), new LegacyPasswordHasher());
    }

    public function testRegisteredUserCanAuthenticate(): void
    {
        $registered = $this->auth->register('alice', 'secret-password');

        self::assertSame($registered->id, $this->auth->authenticate('alice', 'secret-password')?->id);
    }

    public function testWrongPasswordAndUnknownUserAreRejected(): void
    {
        $this->auth->register('alice', 'secret-password');

        self::assertNull($this->auth->authenticate('alice', 'wrong-password'));
        self::assertNull($this->auth->authenticate('bob', 'secret-password'));
    }

    public function testEveryFailedLoginCostsExactlyOneArgon2idOperation(): void
    {
        $users = new UserRepository(TestDatabase::create());
        $hasher = new CountingPasswordHasher();
        $auth = new AuthService($users, $hasher, new LegacyPasswordHasher());
        $users->add('modern', (new Argon2idPasswordHasher())->hash('secret-password'));
        $users->add('legacy', (new LegacyPasswordHasher())->hash('secret-password', 'salt'), 'salt');

        foreach (['modern', 'legacy', 'unknown'] as $username) {
            $hasher->expensiveCalls = 0;

            self::assertNull($auth->authenticate($username, 'wrong-password'));
            self::assertSame(1, $hasher->expensiveCalls, $username);
        }
    }

    public function testUsernameCanOnlyBeRegisteredOnce(): void
    {
        $this->auth->register('alice', 'secret-password');

        $this->expectException(UsernameTaken::class);
        $this->auth->register('alice', 'another-password');
    }
}
