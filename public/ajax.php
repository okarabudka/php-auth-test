<?php

require_once __DIR__ . '/../vendor/autoload.php';

if (!empty($_COOKIE['sid'])) {
    // check session id in cookies
    session_id($_COOKIE['sid']);
}
session_start();

$ajaxRequest = new Okarabudka\AuthModule\Http\AuthorizationAjaxRequest($_REQUEST);
$ajaxRequest->showResponse();
