<?php use Okarabudka\AuthModule\Http\View; ?>
<h1>Sign in</h1>
<form method="post" action="/ajax.php" data-ajax novalidate>
    <p class="alert" data-role="error" role="alert" hidden></p>
    <input type="hidden" name="act" value="login">
    <input type="hidden" name="csrf_token" value="<?= View::e($csrfToken) ?>">

    <label for="username">Username</label>
    <input id="username" name="username" type="text" autocomplete="username" required autofocus>

    <label for="password">Password</label>
    <input id="password" name="password" type="password" autocomplete="current-password" required>

    <button type="submit">Sign in</button>
</form>
<p class="hint">No account yet? <a href="/register.php">Create one</a>.</p>
