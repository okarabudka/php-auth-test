<?php

declare(strict_types=1);

namespace Okarabudka\AuthModule;

use PDO;
use PDOException;
use UnexpectedValueException;

final readonly class UserRepository
{
    private const string SQLSTATE_INTEGRITY_VIOLATION = '23000';

    public function __construct(private PDO $db) {}

    public function findByUsername(string $username): ?User
    {
        $statement = $this->db->prepare('SELECT id, username, password, salt FROM users WHERE username = :username');
        $statement->execute(['username' => $username]);
        $row = $statement->fetch(PDO::FETCH_ASSOC);

        return is_array($row) ? self::hydrate($row) : null;
    }

    /**
     * Relies on the unique index instead of a check-then-insert, so two parallel registrations cannot both succeed.
     *
     * @throws UsernameTaken
     */
    public function add(string $username, string $passwordHash, ?string $legacySalt = null): User
    {
        try {
            $this->db
                ->prepare('INSERT INTO users (username, password, salt) VALUES (:username, :password, :salt)')
                ->execute(['username' => $username, 'password' => $passwordHash, 'salt' => $legacySalt]);
        } catch (PDOException $e) {
            if ($e->getCode() === self::SQLSTATE_INTEGRITY_VIOLATION) {
                throw new UsernameTaken($username, $e);
            }
            throw $e;
        }

        return new User((int) $this->db->lastInsertId(), $username, $passwordHash, $legacySalt);
    }

    /**
     * Clears the legacy salt unless one is given, so a migrated user never falls back to the 2017 scheme.
     */
    public function updatePasswordHash(int $userId, string $passwordHash, ?string $legacySalt = null): void
    {
        $this->db
            ->prepare('UPDATE users SET password = :password, salt = :salt WHERE id = :id')
            ->execute(['password' => $passwordHash, 'salt' => $legacySalt, 'id' => $userId]);
    }

    /**
     * @param array<mixed> $row
     */
    private static function hydrate(array $row): User
    {
        ['id' => $id, 'username' => $username, 'password' => $password, 'salt' => $salt] = $row;
        if (!is_numeric($id) || !is_string($username) || !is_string($password) || !($salt === null || is_string($salt))) {
            throw new UnexpectedValueException('Unexpected row shape in table users.');
        }

        return new User((int) $id, $username, $password, $salt);
    }
}
