<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

$session = Okarabudka\AuthModule\Http\Session::start(Okarabudka\AuthModule\Http\Request::isHttps());

?><!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>PHP Ajax Authorization</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="./vendor/bootstrap/css/bootstrap.min.css">
    <link rel="stylesheet" href="./css/style.css">
</head>

<body>

<div class="container">

    <?php if ($session->userId() !== null): ?>

        <h1>Your are welcome!</h1>

        <form class="ajax" method="post" action="./ajax.php">
            <input type="hidden" name="act" value="logout">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($session->csrfToken()) ?>">
            <div class="form-actions">
                <button class="btn btn-large btn-primary" type="submit">Logout</button>
            </div>
        </form>

    <?php else: ?>

        <form class="form-signin ajax" method="post" action="./ajax.php">
            <div class="main-error alert alert-error hide"></div>

            <h2 class="form-signin-heading">Please sign in</h2>
            <input name="username" type="text" class="input-block-level" placeholder="Username" autofocus>
            <input name="password" type="password" class="input-block-level" placeholder="Password">
            <input type="hidden" name="act" value="login">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($session->csrfToken()) ?>">
            <button class="btn btn-large btn-primary" type="submit">Sign in</button>

            <div class="alert alert-info" style="margin-top:15px;">
                <p>Not have an account? <a href="/register.php">Register it.</a>
            </div>
        </form>

    <?php endif; ?>

</div> <!-- /container -->

<script src="./vendor/jquery-2.0.3.min.js"></script>
<script src="./vendor/bootstrap/js/bootstrap.min.js"></script>
<script src="./js/ajax-form.js"></script>

</body>
</html>
