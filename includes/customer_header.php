<?php
// The top bar and the sidebar of every customer page. It uses header.php for the start of the page.
// Before requiring it, a page sets $title, and $page to the sidebar link that should be blue.
require __DIR__ . '/header.php';

$links = [
    'customer_stores.php' => 'Stores',
    'customer_orders.php' => 'My Orders',
    'customer_history.php' => 'Order History',
    'customer_profile.php' => 'Profile',
];
?>
<script src="assets/alerts.js" defer></script>
<div class="topbar">
    <strong>Customer</strong>
    <form action="customer_stores.php">
        <input name="search" type="search" value="<?= e($search ?? '') ?>"
               placeholder="Search stores..." aria-label="Search stores">
    </form>
    <a class="btn btn-outline" href="customer_cart.php">Cart (<?= count($_SESSION['cart'] ?? []) ?>)</a>
    <a class="btn btn-danger" href="logout.php">Log Out</a>
</div>
<nav class="sidebar">
    <?php foreach ($links as $file => $text): ?>
        <a href="<?= $file ?>" <?= $file === $page ? 'class="selected" aria-current="page"' : '' ?>><?= $text ?></a>
    <?php endforeach; ?>
</nav>
