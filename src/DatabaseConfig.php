<?php

declare(strict_types=1);

namespace Okarabudka\AuthModule;

use PDO;
use RuntimeException;

final readonly class DatabaseConfig
{
    public function __construct(
        public string $host,
        public string $name,
        public string $user,
        #[\SensitiveParameter]
        public string $password,
        public int $port = 3306,
    ) {}

    /**
     * Fails fast instead of falling back to root without a password, as the 2017 code did.
     */
    public static function fromEnvironment(): self
    {
        return new self(
            self::require('DB_HOST'),
            self::require('DB_NAME'),
            self::require('DB_USER'),
            self::require('DB_PASSWORD'),
        );
    }

    public function createPdo(): PDO
    {
        return new PDO(
            sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $this->host, $this->port, $this->name),
            $this->user,
            $this->password,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ],
        );
    }

    private static function require(string $name): string
    {
        $value = getenv($name);
        if ($value === false || $value === '') {
            throw new RuntimeException(sprintf('Environment variable %s is not set.', $name));
        }

        return $value;
    }
}
