<?php

declare(strict_types=1);

namespace Okarabudka\AuthModule\Http;

final class Session
{
    private const string USER_ID = 'user_id';
    private const string REMEMBER_COOKIE = 'sid';
    private const int REMEMBER_DAYS = 7;

    public static function start(): self
    {
        $sid = $_COOKIE[self::REMEMBER_COOKIE] ?? '';
        if (is_string($sid) && $sid !== '') {
            session_id($sid);
        }
        session_start();

        return new self();
    }

    public function userId(): ?int
    {
        $userId = $_SESSION[self::USER_ID] ?? null;

        return is_int($userId) ? $userId : null;
    }

    public function logIn(int $userId, bool $remember): void
    {
        $_SESSION[self::USER_ID] = $userId;

        if ($remember) {
            setcookie(self::REMEMBER_COOKIE, (string) session_id(), [
                'expires' => time() + self::REMEMBER_DAYS * 86400,
                'path' => '/',
                'httponly' => true,
            ]);
        }
    }

    public function logOut(): void
    {
        unset($_SESSION[self::USER_ID]);
        setcookie(self::REMEMBER_COOKIE, '', ['expires' => 1, 'path' => '/']);
    }
}
