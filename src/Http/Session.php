<?php

declare(strict_types=1);

namespace Okarabudka\AuthModule\Http;

final class Session
{
    private const string NAME = 'auth_session';
    private const string USER_ID = 'user_id';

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

    public function logIn(int $userId): void
    {
        // A new id on every privilege change: an id seen before login is worthless afterwards.
        $this->regenerateId();
        $_SESSION[self::USER_ID] = $userId;
    }

    public function logOut(): void
    {
        $_SESSION = [];
        $this->regenerateId();
    }

    private function regenerateId(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }
}
