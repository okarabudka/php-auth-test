<?php use Okarabudka\AuthModule\Http\View; ?>
<h1>Welcome, <?= View::e($username) ?>!</h1>
<p>You are signed in.</p>
<form method="post" action="/ajax.php" data-ajax>
    <p class="alert" data-role="error" role="alert" hidden></p>
    <input type="hidden" name="act" value="logout">
    <input type="hidden" name="csrf_token" value="<?= View::e($csrfToken) ?>">
    <button type="submit">Sign out</button>
</form>
