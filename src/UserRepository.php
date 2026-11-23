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
    public function add(string $username, string $passwordHash, string $salt): User
    {
        try {
            $this->db
                ->prepare('INSERT INTO users (username, password, salt) VALUES (:username, :password, :salt)')
                ->execute(['username' => $username, 'password' => $passwordHash, 'salt' => $salt]);
        } catch (PDOException $e) {
            if ($e->getCode() === self::SQLSTATE_INTEGRITY_VIOLATION) {
                throw new UsernameTaken($username, $e);
            }
            throw $e;
        }

        return new User((int) $this->db->lastInsertId(), $username, $passwordHash, $salt);
    }

    /**
     * @param array<mixed> $row
     */
    private static function hydrate(array $row): User
    {
        ['id' => $id, 'username' => $username, 'password' => $password, 'salt' => $salt] = $row;
        if (!is_numeric($id) || !is_string($username) || !is_string($password) || !is_string($salt)) {
            throw new UnexpectedValueException('Unexpected row shape in table users.');
        }

        return new User((int) $id, $username, $password, $salt);
    }
}
