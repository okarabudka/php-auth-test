<?php

declare(strict_types=1);

use Okarabudka\AuthModule\Http\Request;
use Okarabudka\AuthModule\Http\Session;
use Okarabudka\AuthModule\Http\View;

require_once __DIR__ . '/../vendor/autoload.php';

$session = Session::start(Request::isHttps());
$username = $session->username();

echo $username === null
    ? View::render('register', 'Create an account', ['csrfToken' => $session->csrfToken()])
    : View::render('welcome', 'Welcome', ['csrfToken' => $session->csrfToken(), 'username' => $username]);
