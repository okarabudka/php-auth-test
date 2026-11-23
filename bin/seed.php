<?php

declare(strict_types=1);

// Creates the demo user (idempotent).

use Okarabudka\AuthModule\AuthService;
use Okarabudka\AuthModule\DatabaseConfig;
use Okarabudka\AuthModule\Password\LegacyPasswordHasher;
use Okarabudka\AuthModule\UserRepository;

require __DIR__ . '/../vendor/autoload.php';

$users = new UserRepository(DatabaseConfig::fromEnvironment()->createPdo());
if ($users->findByUsername('demo') === null) {
    (new AuthService($users, new LegacyPasswordHasher()))->register('demo', 'demo-password');
    echo "Created demo user\n";
}
