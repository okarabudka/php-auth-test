<?php

declare(strict_types=1);

namespace Okarabudka\AuthModule\Http;

use Okarabudka\AuthModule\AuthService;
use Okarabudka\AuthModule\UsernameTaken;
use Okarabudka\AuthModule\Validation\InputValidator;

final readonly class AuthController
{
    public function __construct(
        private AuthService $auth,
        private Session $session,
        private InputValidator $validator,
    ) {}

    public function handle(Request $request): JsonResponse
    {
        if ($request->method !== 'POST') {
            return JsonResponse::error(405, 'Method not allowed.', headers: ['Allow' => 'POST']);
        }
        if (!$this->session->isValidCsrfToken($request->csrfToken())) {
            return JsonResponse::error(403, 'Your session has expired. Please reload the page and try again.');
        }

        return match ($request->string('act')) {
            'login' => $this->login($request),
            'logout' => $this->logout(),
            'register' => $this->register($request),
            default => JsonResponse::error(400, 'Unknown action.'),
        };
    }

    private function login(Request $request): JsonResponse
    {
        $username = $request->string('username');
        $password = $request->password('password');

        $errors = $this->validator->login($username, $password);
        if ($errors !== []) {
            return JsonResponse::error(422, 'Please check the highlighted fields.', $errors);
        }

        $user = $this->auth->authenticate($username, $password);
        if ($user === null) {
            // One message for unknown user and wrong password, so the response does not reveal which usernames exist.
            return JsonResponse::error(401, 'Invalid username or password.');
        }

        $this->session->logIn($user->id, $user->username);

        return JsonResponse::ok('Signed in.', '/');
    }

    private function logout(): JsonResponse
    {
        $this->session->logOut();

        return JsonResponse::ok('Signed out.', '/');
    }

    private function register(Request $request): JsonResponse
    {
        $username = $request->string('username');
        $password = $request->password('password1');

        $errors = $this->validator->registration($username, $password, $request->password('password2'));
        if ($errors !== []) {
            return JsonResponse::error(422, 'Please check the highlighted fields.', $errors);
        }

        try {
            $user = $this->auth->register($username, $password);
        } catch (UsernameTaken) {
            return JsonResponse::error(409, 'Please choose another username.', ['username' => 'This username is already taken.']);
        }

        $this->session->logIn($user->id, $user->username);

        return JsonResponse::ok('Account created.', '/', 201);
    }
}
