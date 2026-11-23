<?php

declare(strict_types=1);

namespace Okarabudka\AuthModule\Http;

final class Session
{
    private const string NAME = 'auth_session';
    private const string USER_ID = 'user_id';
    private const string USERNAME = 'username';
    private const string CSRF_TOKEN = 'csrf_token';

    /**
     * @param bool $secure send the cookie over HTTPS only; set when the request came in over HTTPS
     */
    public static function start(bool $secure): self
    {
        session_start([
            'name' => self::NAME,
            // Reject session ids the server did not issue, so an attacker cannot plant a known id (fixation).
            'use_strict_mode' => true,
            'use_only_cookies' => true,
            'cookie_httponly' => true,
            'cookie_samesite' => 'Lax',
            'cookie_secure' => $secure,
        ]);

        return new self();
    }

    public function userId(): ?int
    {
        $userId = $_SESSION[self::USER_ID] ?? null;

        return is_int($userId) ? $userId : null;
    }

    public function username(): ?string
    {
        $username = $_SESSION[self::USERNAME] ?? null;

        return is_string($username) ? $username : null;
    }

    public function logIn(int $userId, string $username): void
    {
        // A new id and CSRF token on every privilege change: values seen before login are worthless afterwards.
        $this->regenerateId();
        unset($_SESSION[self::CSRF_TOKEN]);
        $_SESSION[self::USER_ID] = $userId;
        $_SESSION[self::USERNAME] = $username;
    }

    public function logOut(): void
    {
        $_SESSION = [];
        $this->regenerateId();
    }

    /**
     * Synchronizer token: one random value per session, embedded in every form and sent back with each POST.
     */
    public function csrfToken(): string
    {
        $token = $_SESSION[self::CSRF_TOKEN] ?? null;
        if (!is_string($token)) {
            $token = bin2hex(random_bytes(32));
            $_SESSION[self::CSRF_TOKEN] = $token;
        }

        return $token;
    }

    public function isValidCsrfToken(string $token): bool
    {
        $expected = $_SESSION[self::CSRF_TOKEN] ?? null;

        return is_string($expected) && $token !== '' && hash_equals($expected, $token);
    }

    private function regenerateId(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }
}
