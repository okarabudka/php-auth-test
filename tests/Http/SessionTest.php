<?php

declare(strict_types=1);

namespace Okarabudka\AuthModule\Tests\Http;

use Okarabudka\AuthModule\Http\Session;
use PHPUnit\Framework\TestCase;

final class SessionTest extends TestCase
{
    protected function setUp(): void
    {
        $_SESSION = [];
        session_id('');
        session_start();
    }

    protected function tearDown(): void
    {
        session_destroy();
    }

    public function testLoginIssuesANewSessionId(): void
    {
        $idBeforeLogin = session_id();

        (new Session())->logIn(42);

        self::assertNotSame($idBeforeLogin, session_id());
        self::assertSame(42, (new Session())->userId());
    }

    public function testCsrfTokenIsStableWithinASessionAndRotatedOnLogin(): void
    {
        $session = new Session();
        $token = $session->csrfToken();

        self::assertSame($token, $session->csrfToken());
        self::assertTrue($session->isValidCsrfToken($token));
        self::assertFalse($session->isValidCsrfToken(''));
        self::assertFalse($session->isValidCsrfToken('forged'));

        $session->logIn(42);

        self::assertFalse($session->isValidCsrfToken($token));
        self::assertNotSame($token, $session->csrfToken());
    }

    public function testLogoutClearsTheSessionAndIssuesANewId(): void
    {
        $session = new Session();
        $session->logIn(42);
        $_SESSION['other'] = 'data';
        $idWhileLoggedIn = session_id();

        $session->logOut();

        self::assertNull($session->userId());
        self::assertSame([], $_SESSION);
        self::assertNotSame($idWhileLoggedIn, session_id());
    }
}
