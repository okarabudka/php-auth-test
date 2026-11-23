<?php

declare(strict_types=1);

namespace Okarabudka\AuthModule;

final readonly class User
{
    /**
     * @param ?string $legacySalt set only while the password is still stored in the 2017 format
     */
    public function __construct(
        public int $id,
        public string $username,
        public string $passwordHash,
        public ?string $legacySalt = null,
    ) {}

    public function hasLegacyPassword(): bool
    {
        return $this->legacySalt !== null;
    }
}
