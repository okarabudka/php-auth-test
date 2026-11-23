<?php

require_once __DIR__ . '/../vendor/autoload.php';

if (!empty($_COOKIE['sid'])) {
    // check session id in cookies
    session_id($_COOKIE['sid']);
}
session_start();

try {
    $db = Okarabudka\AuthModule\DatabaseConfig::fromEnvironment()->createPdo();
    $ajaxRequest = new Okarabudka\AuthModule\Http\AuthorizationAjaxRequest($_REQUEST, $db);
    $ajaxRequest->showResponse();
} catch (Throwable $e) {
    error_log((string) $e);
    http_response_code(500);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode(['status' => 'err', 'code' => 'main', 'message' => 'Internal error, please try again later.']);
}
