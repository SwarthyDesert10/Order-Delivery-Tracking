<?php
spl_autoload_register(function (string $class): void {
    $file = __DIR__ . '/../classes/' . $class . '.php';
    if (is_file($file)) {
        require $file;
    }
});

session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax']);

require __DIR__ . '/../db.php'; 

function redirect(string $page): never { header('Location: ' . $page); exit; }
function e(string $text): string { return htmlspecialchars($text); }
function requireLogin(User $user): void {
    $allowed = ($_SESSION['role'] ?? '') === $user->getRole()->value
        && $user->loadById($_SESSION['user_id'])
        && $user->isActive();

    if (!$allowed) { redirect('login.php'); }
}
