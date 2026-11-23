<?php

declare(strict_types=1);

namespace Okarabudka\AuthModule;

final readonly class User
{
    public function __construct(
        public int $id,
        public string $username,
        public string $passwordHash,
        public string $salt,
    ) {}
}
