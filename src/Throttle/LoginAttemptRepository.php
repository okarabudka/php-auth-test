<?php

declare(strict_types=1);

namespace Okarabudka\AuthModule\Throttle;

use PDO;
use UnexpectedValueException;

final readonly class LoginAttemptRepository
{
    public function __construct(private PDO $db) {}

    public function add(string $key, int $attemptedAt): void
    {
        $this->db
            ->prepare('INSERT INTO login_attempts (throttle_key, attempted_at) VALUES (:key, :at)')
            ->execute(['key' => $key, 'at' => $attemptedAt]);
    }

    /**
     * @return list<int> timestamps of failures since $since, newest first
     */
    public function recent(string $key, int $since, int $limit): array
    {
        $statement = $this->db->prepare(
            'SELECT attempted_at FROM login_attempts WHERE throttle_key = :key AND attempted_at > :since'
            . ' ORDER BY attempted_at DESC LIMIT ' . $limit,
        );
        $statement->execute(['key' => $key, 'since' => $since]);

        $timestamps = [];
        foreach ($statement->fetchAll(PDO::FETCH_COLUMN) as $value) {
            if (!is_numeric($value)) {
                throw new UnexpectedValueException('Unexpected attempted_at value in table login_attempts.');
            }
            $timestamps[] = (int) $value;
        }

        return $timestamps;
    }

    public function clear(string $key): void
    {
        $this->db->prepare('DELETE FROM login_attempts WHERE throttle_key = :key')->execute(['key' => $key]);
    }

    public function deleteOlderThan(int $timestamp): void
    {
        $this->db->prepare('DELETE FROM login_attempts WHERE attempted_at <= :ts')->execute(['ts' => $timestamp]);
    }
}
