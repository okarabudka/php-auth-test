<?php

// Creates the demo user with the original 2017 code, so its password is stored in the legacy format.

require __DIR__ . '/../vendor/autoload.php';

$user = new Okarabudka\AuthModule\User(Okarabudka\AuthModule\DatabaseConfig::fromEnvironment()->createPdo());
if ($user->getSalt('demo') === false) {
    $user->create('demo', 'demo-password');
    echo "Created demo user\n";
}
