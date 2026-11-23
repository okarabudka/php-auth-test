<?php use Okarabudka\AuthModule\Http\View; ?>
<h1>Create an account</h1>
<form method="post" action="/ajax.php" data-ajax novalidate>
    <p class="alert" data-role="error" role="alert" hidden></p>
    <input type="hidden" name="act" value="register">
    <input type="hidden" name="csrf_token" value="<?= View::e($csrfToken) ?>">

    <label for="username">Username</label>
    <input id="username" name="username" type="text" autocomplete="username" required autofocus>

    <label for="password1">Password</label>
    <input id="password1" name="password1" type="password" autocomplete="new-password" required>

    <label for="password2">Confirm password</label>
    <input id="password2" name="password2" type="password" autocomplete="new-password" required>

    <button type="submit">Create account</button>
</form>
<p class="hint">Already registered? <a href="/">Sign in</a>.</p>
