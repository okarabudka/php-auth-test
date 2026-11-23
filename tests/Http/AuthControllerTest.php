<?php

declare(strict_types=1);

namespace Okarabudka\AuthModule\Tests\Http;

use Okarabudka\AuthModule\AuthService;
use Okarabudka\AuthModule\Http\AuthController;
use Okarabudka\AuthModule\Http\Request;
use Okarabudka\AuthModule\Http\Session;
use Okarabudka\AuthModule\Password\LegacyPasswordHasher;
use Okarabudka\AuthModule\Password\PasswordHasher;
use Okarabudka\AuthModule\Tests\TestDatabase;
use Okarabudka\AuthModule\UserRepository;
use PHPUnit\Framework\TestCase;

final class AuthControllerTest extends TestCase
{
    private AuthController $controller;
    private Session $session;

    protected function setUp(): void
    {
        $_SESSION = [];
        $this->session = new Session();
        $this->controller = new AuthController(
            new AuthService(new UserRepository(TestDatabase::create()), new PasswordHasher(), new LegacyPasswordHasher()),
            $this->session,
        );
    }

    public function testRegisterLogsTheNewUserIn(): void
    {
        $response = $this->post(['act' => 'register', 'username' => 'alice', 'password1' => 'secret-password', 'password2' => 'secret-password']);

        self::assertSame('ok', $response['status']);
        self::assertNotNull($this->session->userId());
    }

    public function testLoginWithTheRightPassword(): void
    {
        $this->post(['act' => 'register', 'username' => 'alice', 'password1' => 'secret-password', 'password2' => 'secret-password']);
        $_SESSION = [];

        $response = $this->post(['act' => 'login', 'username' => 'alice', 'password' => 'secret-password']);

        self::assertSame('ok', $response['status']);
        self::assertNotNull($this->session->userId());
    }

    public function testLoginWithAWrongPassword(): void
    {
        $response = $this->post(['act' => 'login', 'username' => 'alice', 'password' => 'wrong']);

        self::assertSame(['status' => 'err', 'code' => 'password', 'message' => 'Invalid username or password', 'data' => null], $response);
        self::assertNull($this->session->userId());
    }

    public function testPasswordConfirmationMustMatch(): void
    {
        $response = $this->post(['act' => 'register', 'username' => 'alice', 'password1' => 'one', 'password2' => 'two']);

        self::assertSame('password2', $response['code']);
    }

    public function testOnlyPostIsAllowed(): void
    {
        $response = $this->controller->handle(new Request('GET', ['act' => 'login']));

        self::assertSame(405, $response->status);
        self::assertSame(['Allow' => 'POST'], $response->headers);
    }

    public function testUnknownActionIsABadRequest(): void
    {
        $request = new Request('POST', ['act' => 'drop', 'csrf_token' => $this->session->csrfToken()]);

        self::assertSame(400, $this->controller->handle($request)->status);
    }

    public function testPostWithoutCsrfTokenIsForbidden(): void
    {
        $response = $this->controller->handle(new Request('POST', ['act' => 'login', 'username' => 'a', 'password' => 'b']));

        self::assertSame(403, $response->status);
        self::assertNull($this->session->userId());
    }

    public function testPostWithAForeignCsrfTokenIsForbidden(): void
    {
        $this->session->csrfToken();
        $request = new Request('POST', ['act' => 'logout'], str_repeat('a', 64));

        self::assertSame(403, $this->controller->handle($request)->status);
    }

    public function testCsrfTokenIsAcceptedFromTheHeader(): void
    {
        $request = new Request('POST', ['act' => 'logout'], $this->session->csrfToken());

        self::assertSame(200, $this->controller->handle($request)->status);
    }

    /**
     * @param array<string, string> $params
     *
     * @return array<string, mixed>
     */
    private function post(array $params): array
    {
        return $this->controller->handle(new Request('POST', $params + ['csrf_token' => $this->session->csrfToken()]))->body;
    }
}
