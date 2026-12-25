<?php
// Shows the message that was saved in the session before a redirect, and any errors.
// $errors is a list that the page can fill in before requiring this file.
$errors ??= [];
if (isset($_SESSION['error'])) { $errors[] = $_SESSION['error']; }
$message = $_SESSION['message'] ?? '';
unset($_SESSION['message'], $_SESSION['error']); // so they are only shown once
?>
<?php if ($message !== ''): ?>
    <p class="success" role="status"><?= e($message) ?></p>
<?php endif; ?>
<?php foreach ($errors as $error): ?>
    <p class="error" role="alert"><?= e($error) ?></p>
<?php endforeach; ?>
