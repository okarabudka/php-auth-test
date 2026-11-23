<?php

// Creates the demo user with the original 2017 code, so its password is stored in the legacy format.

require __DIR__ . '/../classes/Auth.class.php';

$user = new Auth\User();
if ($user->getSalt('demo') === false) {
    $user->create('demo', 'demo-password');
    echo "Created demo user\n";
}
