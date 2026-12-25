<?php
require 'includes/start.php';

$user = new Customer($pdo);
requireLogin($user);

Order::updateAll($pdo); // marks late orders as Delayed first
$orders = $user->viewOrderHistory();

$title = 'Order History';
$page = 'customer_history.php';
require 'includes/customer_header.php';
?>
<main class="content">
    <h1>Order History</h1>

    <?php if (!$orders): ?>
        <p>You have no finished orders yet. <a href="customer_orders.php">See your current orders</a></p>
    <?php else: ?>
        <div class="table-scroll">
            <table>
                <tr><th>Order</th><th>Store</th><th>Placed</th><th>Status</th><th class="number">Total (JD)</th><th></th></tr>
                <?php foreach ($orders as $order): ?>
                    <?php $status = $order->getStatus()->value; ?>
                    <tr>
                        <td>#<?= e($order->getOrderId()) ?></td>
                        <td><?= e($order->getStoreName()) ?></td>
                        <td><?= $order->getCreatedAt()->format('j M Y, H:i') ?></td>
                        <!-- The class is the status in small letters, such as "delivered", and gives it its colour -->
                        <td><span class="status <?= strtolower($status) ?>"><?= $status ?></span></td>
                        <td class="number"><?= number_format($order->calculateTotal(), 2) ?></td>
                        <td><a class="btn btn-outline btn-small"
                               href="customer_order.php?id=<?= urlencode($order->getOrderId()) ?>">View</a></td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>
    <?php endif; ?>
</main>
<?php require 'includes/footer.php'; ?>
