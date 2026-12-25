<?php
// The top bar and the sidebar of every admin page, made like customer_header.php.
// The search box searches the page that is open, except in Settings, where it searches the orders.
require __DIR__ . '/header.php';

$links = [
    'admin_orders.php' => 'Orders',
    'admin_stores.php' => 'Stores',
    'admin_workers.php' => 'Workers',
    'admin_drivers.php' => 'Drivers',
    'admin_customers.php' => 'Customers',
    'admin_reviews.php' => 'Reviews',
    'admin_settings.php' => 'Settings',
];
$searchPage = $page === 'admin_settings.php' ? 'admin_orders.php' : $page;
$searchHint = 'Search ' . strtolower($links[$searchPage]);
?>
<div class="topbar">
    <strong>Admin</strong>
<?php if ($page !== 'admin_settings.php'): ?>
    <form action="<?= $searchPage ?>">
        <input name="search" type="search" value="<?= e($search ?? '') ?>"
               placeholder="<?= $searchHint ?>..." aria-label="<?= $searchHint ?>">
    </form>
<?php endif; ?>
    <a class="btn btn-danger" href="logout.php">Log Out</a>
</div>
<nav class="sidebar">
    <?php foreach ($links as $file => $text): ?>
        <a href="<?= $file ?>" <?= $file === $page ? 'class="selected" aria-current="page"' : '' ?>><?= $text ?></a>
    <?php endforeach; ?>
</nav>
