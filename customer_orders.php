<?php
require 'includes/start.php';

$user = new Customer($pdo);
requireLogin($user);

Order::updateAll($pdo); // marks late orders as Delayed first
$orders = $user->viewCurrentOrders();

$title = 'My Orders';
$page = 'customer_orders.php';
require 'includes/customer_header.php';
?>
<main class="content">
    <h1>My Orders</h1>

    <?php if (!$orders): ?>
        <p>You have no orders on their way. <a href="customer_stores.php">Browse stores</a></p>
    <?php else: ?>
        <div class="table-scroll">
            <table>
                <tr><th>Order</th><th>Store</th><th>Placed</th><th>Status</th><th class="number">Total (JD)</th><th></th></tr>
                <?php foreach ($orders as $order): ?>
                    <tr>
                        <td>#<?= e($order->getOrderId()) ?></td>
                        <td><?= e($order->getStoreName()) ?></td>
                        <td><?= $order->getCreatedAt()->format('j M Y, H:i') ?></td>
                        <td><span class="status"><?= $order->getStatus()->value ?></span></td>
                        <td class="number"><?= number_format($order->calculateTotal(), 2) ?></td>
                        <td><a class="btn btn-outline btn-small"
                               href="customer_order.php?id=<?= urlencode($order->getOrderId()) ?>">Track</a></td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>
    <?php endif; ?>
</main>
<?php require 'includes/footer.php'; ?>
