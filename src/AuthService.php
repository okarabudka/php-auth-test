<?php

declare(strict_types=1);

namespace Okarabudka\AuthModule;

use Okarabudka\AuthModule\Password\LegacyPasswordHasher;
use Okarabudka\AuthModule\Password\PasswordHasher;

final readonly class AuthService
{
    public function __construct(
        private UserRepository $users,
        private PasswordHasher $hasher,
        private LegacyPasswordHasher $legacyHasher,
    ) {}

    /**
     * @throws UsernameTaken
     */
    public function register(string $username, #[\SensitiveParameter] string $password): User
    {
        return $this->users->add($username, $this->hasher->hash($password));
    }

    public function authenticate(string $username, #[\SensitiveParameter] string $password): ?User
    {
        $user = $this->users->findByUsername($username);
        if ($user === null || !$this->verify($user, $password)) {
            return null;
        }

        // The plain password is only available here, so this is the one place a stored hash can be upgraded:
        // 2017 MD5 hashes once, and modern hashes whenever the algorithm or cost changes.
        if ($user->hasLegacyPassword() || $this->hasher->needsRehash($user->passwordHash)) {
            $this->users->updatePasswordHash($user->id, $this->hasher->hash($password));
        }

        return $user;
    }

    private function verify(User $user, #[\SensitiveParameter] string $password): bool
    {
        if ($user->legacySalt !== null) {
            return $this->legacyHasher->verify($password, $user->passwordHash, $user->legacySalt);
        }

        return $this->hasher->verify($password, $user->passwordHash);
    }
}
