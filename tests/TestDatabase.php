<?php

declare(strict_types=1);

namespace Okarabudka\AuthModule\Tests;

use PDO;
use RuntimeException;

final class TestDatabase
{
    public static function create(): PDO
    {
        $pdo = new PDO('sqlite::memory:', null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $schema = file_get_contents(__DIR__ . '/schema.sqlite.sql');
        if ($schema === false) {
            throw new RuntimeException('Cannot read the test schema.');
        }
        $pdo->exec($schema);

        return $pdo;
    }
}
