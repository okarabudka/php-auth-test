<?php

declare(strict_types=1);

namespace Okarabudka\AuthModule\Validation;

/**
 * Returns field => message for every invalid field, so the form can mark all of them at once.
 */
final class InputValidator
{
    public const int USERNAME_MIN = 3;
    public const int USERNAME_MAX = 32;
    public const int PASSWORD_MIN = 8;
    // Long enough for any passphrase, short enough that nobody can make the server hash megabytes.
    public const int PASSWORD_MAX = 1024;
    private const string USERNAME_PATTERN = '/^[A-Za-z0-9_.-]+$/';

    /**
     * Only presence and an upper bound: accounts from 2017 may not meet today's registration rules.
     *
     * @return array<string, string>
     */
    public function login(string $username, #[\SensitiveParameter] string $password): array
    {
        $errors = [];
        if ($username === '') {
            $errors['username'] = 'Enter your username.';
        } elseif (mb_strlen($username) > 255) {
            $errors['username'] = 'This username is too long.';
        }
        if ($password === '') {
            $errors['password'] = 'Enter your password.';
        } elseif (strlen($password) > self::PASSWORD_MAX) {
            $errors['password'] = 'This password is too long.';
        }

        return $errors;
    }

    /**
     * @return array<string, string>
     */
    public function registration(
        string $username,
        #[\SensitiveParameter]
        string $password,
        #[\SensitiveParameter]
        string $confirmation,
    ): array {
        $errors = [];

        $length = mb_strlen($username);
        if ($username === '') {
            $errors['username'] = 'Choose a username.';
        } elseif ($length < self::USERNAME_MIN || $length > self::USERNAME_MAX) {
            $errors['username'] = sprintf('Use %d to %d characters.', self::USERNAME_MIN, self::USERNAME_MAX);
        } elseif (preg_match(self::USERNAME_PATTERN, $username) !== 1) {
            $errors['username'] = 'Use only letters, digits, dot, dash and underscore.';
        }

        if ($password === '') {
            $errors['password1'] = 'Choose a password.';
        } elseif (mb_strlen($password) < self::PASSWORD_MIN) {
            $errors['password1'] = sprintf('Use at least %d characters.', self::PASSWORD_MIN);
        } elseif (strlen($password) > self::PASSWORD_MAX) {
            $errors['password1'] = sprintf('Use at most %d characters.', self::PASSWORD_MAX);
        }

        if ($confirmation !== $password) {
            $errors['password2'] = 'The passwords do not match.';
        }

        return $errors;
    }
}
