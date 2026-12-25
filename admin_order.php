<?php
require 'includes/start.php';

$user = new Admin($pdo);
requireLogin($user);

Order::updateAll($pdo); // marks late orders as Delayed first
$order = $user->viewOrder($_GET['id'] ?? '');
if (!$order) { redirect('admin_orders.php'); }

$status = $order->getStatus()->value;

$title = 'Order #' . $order->getOrderId();
$page = 'admin_orders.php';
require 'includes/admin_header.php';
?>
<main class="content">
    <div class="title-row">
        <h1>Order #<?= e($order->getOrderId()) ?></h1>
        <span class="status <?= strtolower($status) ?>"><?= $status ?></span>
    </div>

    <div class="card order-items">
        <h2>Details</h2>
        <p>Customer <span><?= e($order->getCustomerName()) ?>, <?= e($order->getCustomerPhone()) ?></span></p>
        <p>Delivery address <span><?= e($order->getDeliveryAddress()) ?></span></p>
        <p>Store <span><?= e($order->getStoreName()) ?></span></p>
        <p>Driver <span><?= $order->getDriverName() === ''
            ? 'Not assigned' : e($order->getDriverName() . ', ' . $order->getDriverPhone()) ?></span></p>
        <p>Placed <span><?= $order->getCreatedAt()->format('j M Y, H:i') ?></span></p>
        <p>Estimated delivery <span><?= $order->getEstimatedArrival()?->format('j M Y') ?? 'Not set' ?></span></p>
    </div>

    <div class="card order-items">
        <h2>Items</h2>
        <?php foreach ($order->getItems() as $item): ?>
            <p>
                <?= e($item->getElectronic()->getName()) ?> (<?= $item->getQuantity() ?> x <?= number_format($item->getUnitPrice(), 2) ?>)
                <span><?= number_format($item->getSubtotal(), 2) ?></span>
            </p>
        <?php endforeach; ?>
        <p class="total">Subtotal <span><?= number_format($order->getSubtotal(), 2) ?></span></p>
        <p>Tax <span><?= number_format($order->getTaxAmount(), 2) ?></span></p>
        <p>Delivery fee <span><?= number_format($order->getDeliveryFee(), 2) ?></span></p>
        <p class="total">Total (JD) <span><?= number_format($order->calculateTotal(), 2) ?></span></p>
    </div>

    <p><a href="admin_orders.php">Back to all orders</a></p>
</main>
<?php require 'includes/footer.php'; ?>
