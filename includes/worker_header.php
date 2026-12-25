<?php
// The top bar and the sidebar of the store worker's page, made like customer_header.php.
require __DIR__ . '/header.php';

$links = [
    'worker_orders.php?tab=incoming' => 'Incoming',
    'worker_orders.php?tab=confirmed' => 'Confirmed',
    'worker_orders.php?tab=prepared' => 'Prepared',
];
?>
<div class="topbar">
    <strong>Store Worker</strong>
    <a class="btn btn-danger" href="logout.php">Log Out</a>
</div>
<nav class="sidebar">
    <?php foreach ($links as $link => $text): ?>
        <a href="<?= $link ?>" <?= $link === $page ? 'class="selected" aria-current="page"' : '' ?>><?= $text ?></a>
    <?php endforeach; ?>
</nav>
