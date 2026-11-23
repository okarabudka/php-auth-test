<?php

declare(strict_types=1);

namespace Okarabudka\AuthModule\Tests\Http;

use Okarabudka\AuthModule\AuthService;
use Okarabudka\AuthModule\Http\AuthController;
use Okarabudka\AuthModule\Http\JsonResponse;
use Okarabudka\AuthModule\Http\Request;
use Okarabudka\AuthModule\Http\Session;
use Okarabudka\AuthModule\Password\Argon2idPasswordHasher;
use Okarabudka\AuthModule\Password\LegacyPasswordHasher;
use Okarabudka\AuthModule\Tests\FrozenClock;
use Okarabudka\AuthModule\Tests\TestDatabase;
use Okarabudka\AuthModule\Throttle\LoginAttemptRepository;
use Okarabudka\AuthModule\Throttle\LoginThrottle;
use Okarabudka\AuthModule\UserRepository;
use Okarabudka\AuthModule\Validation\InputValidator;
use PHPUnit\Framework\TestCase;

final class AuthControllerTest extends TestCase
{
    private AuthController $controller;
    private Session $session;

    protected function setUp(): void
    {
        $_SESSION = [];
        $db = TestDatabase::create();
        $this->session = new Session();
        $this->controller = new AuthController(
            new AuthService(new UserRepository($db), new Argon2idPasswordHasher(), new LegacyPasswordHasher()),
            $this->session,
            new InputValidator(),
            new LoginThrottle(new LoginAttemptRepository($db), new FrozenClock()),
        );
    }

    public function testRegisterCreatesTheUserAndLogsIn(): void
    {
        $response = $this->register('alice', 'secret-password');

        self::assertSame(201, $response->status);
        self::assertSame(['status' => 'ok', 'message' => 'Account created.', 'redirect' => '/'], $response->body);
        self::assertSame('alice', $this->session->username());
    }

    public function testRegisterReportsEveryInvalidField(): void
    {
        $response = $this->post(['act' => 'register', 'username' => 'a b', 'password1' => 'short', 'password2' => 'other']);

        self::assertSame(422, $response->status);
        self::assertSame('error', $response->body['status']);
        self::assertSame(['username', 'password1', 'password2'], array_keys($this->errors($response)));
        self::assertNull($this->session->userId());
    }

    public function testTakenUsernameIsAConflict(): void
    {
        $this->register('alice', 'secret-password');
        $_SESSION = [];

        $response = $this->register('alice', 'another-password');

        self::assertSame(409, $response->status);
        self::assertSame(['username'], array_keys($this->errors($response)));
    }

    public function testLoginWithTheRightPassword(): void
    {
        $this->register('alice', 'secret-password');
        $_SESSION = [];

        $response = $this->post(['act' => 'login', 'username' => 'alice', 'password' => 'secret-password']);

        self::assertSame(200, $response->status);
        self::assertNotNull($this->session->userId());
    }

    public function testWrongPasswordAndUnknownUserGetTheSameAnswer(): void
    {
        $this->register('alice', 'secret-password');
        $_SESSION = [];

        $wrongPassword = $this->post(['act' => 'login', 'username' => 'alice', 'password' => 'wrong-password']);
        $unknownUser = $this->post(['act' => 'login', 'username' => 'bob', 'password' => 'wrong-password']);

        self::assertSame(401, $wrongPassword->status);
        self::assertEquals($wrongPassword, $unknownUser);
        self::assertNull($this->session->userId());
    }

    public function testRepeatedFailuresLockTheLoginEvenForTheRightPassword(): void
    {
        $this->register('alice', 'secret-password');
        $_SESSION = [];
        for ($i = 0; $i < LoginThrottle::MAX_FAILURES; ++$i) {
            $this->post(['act' => 'login', 'username' => 'alice', 'password' => 'wrong-password']);
        }

        $response = $this->post(['act' => 'login', 'username' => 'alice', 'password' => 'secret-password']);

        self::assertSame(429, $response->status);
        self::assertSame(['Retry-After' => (string) LoginThrottle::WINDOW_SECONDS], $response->headers);
        self::assertNull($this->session->userId());
    }

    public function testLoginRequiresBothFields(): void
    {
        $response = $this->post(['act' => 'login', 'username' => ' ', 'password' => '']);

        self::assertSame(422, $response->status);
        self::assertSame(['username', 'password'], array_keys($this->errors($response)));
    }

    public function testPasswordIsNotTrimmed(): void
    {
        $this->register('alice', ' secret-password ');
        $_SESSION = [];

        self::assertSame(401, $this->post(['act' => 'login', 'username' => 'alice', 'password' => 'secret-password'])->status);
        self::assertSame(200, $this->post(['act' => 'login', 'username' => 'alice', 'password' => ' secret-password '])->status);
    }

    public function testLogoutEndsTheSession(): void
    {
        $this->register('alice', 'secret-password');

        $response = $this->post(['act' => 'logout']);

        self::assertSame(200, $response->status);
        self::assertNull($this->session->userId());
    }

    public function testOnlyPostIsAllowed(): void
    {
        $response = $this->controller->handle(new Request('GET', ['act' => 'logout']));

        self::assertSame(405, $response->status);
        self::assertSame(['Allow' => 'POST'], $response->headers);
    }

    public function testUnknownActionIsABadRequest(): void
    {
        self::assertSame(400, $this->post(['act' => 'drop'])->status);
    }

    public function testPostWithoutCsrfTokenIsForbidden(): void
    {
        $response = $this->controller->handle(new Request('POST', ['act' => 'register', 'username' => 'alice', 'password1' => 'secret-password', 'password2' => 'secret-password']));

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

    private function register(string $username, string $password): JsonResponse
    {
        return $this->post(['act' => 'register', 'username' => $username, 'password1' => $password, 'password2' => $password]);
    }

    /**
     * @param array<string, string> $params
     */
    private function post(array $params): JsonResponse
    {
        $params += ['csrf_token' => $this->session->csrfToken()];

        return $this->controller->handle(new Request('POST', $params, clientIp: '203.0.113.7'));
    }

    /**
     * @return array<mixed>
     */
    private function errors(JsonResponse $response): array
    {
        $errors = $response->body['errors'] ?? null;
        self::assertIsArray($errors);

        return $errors;
    }
}
