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
