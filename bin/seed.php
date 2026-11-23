<?php

declare(strict_types=1);

// Creates the demo user, or resets it, with a password in the 2017 format, so the migration to Argon2id on the
// first login can be watched again after every `make seed`.

use Okarabudka\AuthModule\DatabaseConfig;
use Okarabudka\AuthModule\Password\LegacyPasswordHasher;
use Okarabudka\AuthModule\UserRepository;

require __DIR__ . '/../vendor/autoload.php';

const DEMO_USERNAME = 'demo';
const DEMO_PASSWORD = 'demo-password';

$users = new UserRepository(DatabaseConfig::fromEnvironment()->createPdo());
$salt = uniqid();
$legacyHash = (new LegacyPasswordHasher())->hash(DEMO_PASSWORD, $salt);

$demo = $users->findByUsername(DEMO_USERNAME);
if ($demo === null) {
    $users->add(DEMO_USERNAME, $legacyHash, $salt);
} else {
    $users->updatePasswordHash($demo->id, $legacyHash, $salt);
}
echo 'Demo user "' . DEMO_USERNAME . "\" has a 2017-style MD5 password hash.\n";
