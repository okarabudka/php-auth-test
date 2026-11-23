<?php

declare(strict_types=1);

namespace Okarabudka\AuthModule\Tests;

use Okarabudka\AuthModule\AuthService;
use Okarabudka\AuthModule\Password\LegacyPasswordHasher;
use Okarabudka\AuthModule\Password\PasswordHasher;
use Okarabudka\AuthModule\UsernameTaken;
use Okarabudka\AuthModule\UserRepository;
use PHPUnit\Framework\TestCase;

final class AuthServiceTest extends TestCase
{
    private AuthService $auth;

    protected function setUp(): void
    {
        $this->auth = new AuthService(new UserRepository(TestDatabase::create()), new PasswordHasher(), new LegacyPasswordHasher());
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

    public function testUsernameCanOnlyBeRegisteredOnce(): void
    {
        $this->auth->register('alice', 'secret-password');

        $this->expectException(UsernameTaken::class);
        $this->auth->register('alice', 'another-password');
    }
}
