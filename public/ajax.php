<?php

declare(strict_types=1);

use Okarabudka\AuthModule\AuthService;
use Okarabudka\AuthModule\DatabaseConfig;
use Okarabudka\AuthModule\Http\AuthController;
use Okarabudka\AuthModule\Http\JsonResponse;
use Okarabudka\AuthModule\Http\Request;
use Okarabudka\AuthModule\Http\Session;
use Okarabudka\AuthModule\Password\Argon2idPasswordHasher;
use Okarabudka\AuthModule\Password\LegacyPasswordHasher;
use Okarabudka\AuthModule\UserRepository;
use Okarabudka\AuthModule\Validation\InputValidator;

require_once __DIR__ . '/../vendor/autoload.php';

try {
    $users = new UserRepository(DatabaseConfig::fromEnvironment()->createPdo());
    $controller = new AuthController(
        new AuthService($users, new Argon2idPasswordHasher(), new LegacyPasswordHasher()),
        Session::start(Request::isHttps()),
        new InputValidator(),
    );
    $response = $controller->handle(Request::fromGlobals());
} catch (Throwable $e) {
    error_log((string) $e);
    $response = JsonResponse::error(500, 'Something went wrong on our side. Please try again later.');
}

$response->send();
