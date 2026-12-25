<?php
require 'includes/start.php';

$error = '';
$login = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = str_replace(' ', '', $_POST['login'] ?? '');
    $password = $_POST['password'] ?? '';

    foreach ([new Customer($pdo), new StoreWorker($pdo), new Admin($pdo)] as $user) {
        if ($user->logIn($login, $password)) { redirect($user->getHomePage()); }
    }

    $error = 'Wrong details, or this account is deactivated.';
}

$title = 'Log In';
require 'includes/header.php';
?>
<main class="center">
    <form class="card login-card" method="post">
        <img class="logo" src="assets/logo.png" alt="TechGo logo">
        <h1>Log In</h1>

        <?php if ($error !== ''): ?>
            <p class="error" role="alert"><?= e($error) ?></p>
        <?php endif; ?>

        <label for="login">Email or phone number</label>
        <input id="login" name="login" value="<?= e($login) ?>"
               placeholder="you@email.com / 07X XXX XXXX" autocomplete="username" required autofocus>

        <label for="password">Password</label>
        <input id="password" name="password" type="password"
               placeholder="••••••••" autocomplete="current-password" required>

        <button class="btn btn-main" type="submit">Log In</button>
        <a class="center-link" href="register.php">Register</a>
    </form>
</main>
<?php require 'includes/footer.php'; ?>