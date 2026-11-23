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

    /**
     * Every failed path costs one Argon2id operation, like a wrong password for a migrated user does, so the
     * response time does not tell whether a username exists or still has a 2017 hash.
     */
    public function authenticate(string $username, #[\SensitiveParameter] string $password): ?User
    {
        $user = $this->users->findByUsername($username);
        if ($user === null) {
            $this->hasher->hash($password);

            return null;
        }

        if ($user->legacySalt !== null) {
            if (!$this->legacyHasher->verify($password, $user->passwordHash, $user->legacySalt)) {
                $this->hasher->hash($password);

                return null;
            }
        } elseif (!$this->hasher->verify($password, $user->passwordHash)) {
            return null;
        }

        // The plain password is only available here, so this is the one place a stored hash can be upgraded:
        // 2017 MD5 hashes once, and modern hashes whenever the algorithm or cost changes.
        if ($user->hasLegacyPassword() || $this->hasher->needsRehash($user->passwordHash)) {
            $this->users->updatePasswordHash($user->id, $this->hasher->hash($password));
        }

        return $user;
    }
}
