<?php

declare(strict_types=1);

namespace Okarabudka\AuthModule;

use Okarabudka\AuthModule\Password\LegacyPasswordHasher;

final readonly class AuthService
{
    public function __construct(
        private UserRepository $users,
        private LegacyPasswordHasher $hasher,
    ) {}

    /**
     * @throws UsernameTaken
     */
    public function register(string $username, #[\SensitiveParameter] string $password): User
    {
        $salt = uniqid();

        return $this->users->add($username, $this->hasher->hash($password, $salt), $salt);
    }

    public function authenticate(string $username, #[\SensitiveParameter] string $password): ?User
    {
        $user = $this->users->findByUsername($username);
        if ($user === null || !$this->hasher->verify($password, $user->passwordHash, $user->salt)) {
            return null;
        }

        return $user;
    }
}
