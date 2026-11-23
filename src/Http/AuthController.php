<?php

declare(strict_types=1);

namespace Okarabudka\AuthModule\Http;

use Okarabudka\AuthModule\AuthService;
use Okarabudka\AuthModule\UsernameTaken;

final readonly class AuthController
{
    public function __construct(
        private AuthService $auth,
        private Session $session,
    ) {}

    public function handle(Request $request): JsonResponse
    {
        if ($request->method !== 'POST') {
            return JsonResponse::error('main', 'Method Not Allowed', 405, ['Allow' => 'POST']);
        }
        if (!$this->session->isValidCsrfToken($request->csrfToken())) {
            return JsonResponse::error('main', 'Your session has expired. Please reload the page and try again.', 403);
        }

        return match ($request->string('act')) {
            'login' => $this->login($request),
            'logout' => $this->logout(),
            'register' => $this->register($request),
            default => JsonResponse::error('main', 'Bad Request', 400),
        };
    }

    private function login(Request $request): JsonResponse
    {
        $username = $request->string('username');
        $password = $request->string('password');

        if ($username === '') {
            return JsonResponse::error('username', 'Enter the username');
        }
        if ($password === '') {
            return JsonResponse::error('password', 'Enter the password');
        }

        $user = $this->auth->authenticate($username, $password);
        if ($user === null) {
            return JsonResponse::error('password', 'Invalid username or password');
        }

        $this->session->logIn($user->id, $user->username);

        return JsonResponse::ok(sprintf('Hello, %s! Access granted.', $user->username), '/');
    }

    private function logout(): JsonResponse
    {
        $this->session->logOut();

        return JsonResponse::ok('Logged out.', '/');
    }

    private function register(Request $request): JsonResponse
    {
        $username = $request->string('username');
        $password = $request->string('password1');
        $confirmation = $request->string('password2');

        if ($username === '') {
            return JsonResponse::error('username', 'Enter the username');
        }
        if ($password === '') {
            return JsonResponse::error('password1', 'Enter the password');
        }
        if ($confirmation === '') {
            return JsonResponse::error('password2', 'Confirm the password');
        }
        if ($password !== $confirmation) {
            return JsonResponse::error('password2', 'Confirm password is not match');
        }

        try {
            $user = $this->auth->register($username, $password);
        } catch (UsernameTaken) {
            return JsonResponse::error('username', 'User exists: ' . $username);
        }

        $this->session->logIn($user->id, $user->username);

        return JsonResponse::ok(sprintf('Hello, %s! Thank you for registration.', $user->username), '/');
    }
}
