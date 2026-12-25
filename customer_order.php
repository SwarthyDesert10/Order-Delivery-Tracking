<?php
require 'includes/start.php';

$user = new Customer($pdo);
requireLogin($user);

Order::updateAll($pdo); // marks late orders as Delayed first
$order = $user->viewOrder($_GET['id'] ?? '');
if (!$order) { redirect('customer_orders.php'); }

$error = '';
if (isset($_POST['cancel'])) {
    if ($user->cancelOrder($order)) {
        redirect('customer_order.php?id=' . $order->getOrderId());
    }
    $error = 'This order is not Pending anymore, so it cannot be cancelled.';
    $order = $user->viewOrder($order->getOrderId()); // load it again to show the new status
}

if (isset($_POST['received'])) {
    $received = $_POST['received'] === 'yes';
    if ($user->confirmDelivery($order, $received)) {
        $_SESSION['message'] = $received
            ? 'Thank you! The order is now Delivered.'
            : 'Thank you for telling us. The order is now marked as Delayed.';
        redirect('customer_order.php?id=' . $order->getOrderId());
    }
    $error = 'This order cannot be answered right now.';
    $order = $user->viewOrder($order->getOrderId());
}

// The message is shown once, then removed from the session.
$message = $_SESSION['message'] ?? '';
unset($_SESSION['message']);

$status = $order->getStatus();

// The stages in the order that they happen. A late order ends with Delayed instead of Delivered.
$stages = [
    OrderStatus::PENDING, OrderStatus::CONFIRMED, OrderStatus::PREPARED, OrderStatus::SHIPPING,
    $status === OrderStatus::DELAYED ? OrderStatus::DELAYED : OrderStatus::DELIVERED,
];
$current = array_search($status, $stages, true); // the position of the current stage, from 0 to 4

$title = 'Order #' . $order->getOrderId();
$page = $status->isFinished() ? 'customer_history.php' : 'customer_orders.php';
require 'includes/customer_header.php';
?>
<main class="content">
    <div class="title-row">
        <h1>Order #<?= e($order->getOrderId()) ?></h1>
        <span>Store: <?= e($order->getStoreName()) ?></span>
    </div>

    <?php if ($message !== ''): ?>
        <p class="success" role="status"><?= e($message) ?></p>
    <?php endif; ?>
    <?php if ($error !== ''): ?>
        <p class="error" role="alert"><?= e($error) ?></p>
    <?php endif; ?>

    <?php if ($status === OrderStatus::CANCELLED): ?>
        <p class="error">This order was cancelled.</p>
    <?php else: ?>
        <ol class="stages">
            <?php foreach ($stages as $position => $stage): ?>
                <li class="<?= $position <= $current ? 'done' : '' ?> <?= $position === $current ? 'current' : '' ?>"
                    <?= $position === $current ? 'aria-current="step"' : '' ?>><?= $stage->value ?></li>
            <?php endforeach; ?>
        </ol>
        <p><strong>Estimated delivery:
            <?= $order->getEstimatedArrival()?->format('l, j F Y') ?? 'set when the order is shipping' ?></strong></p>
    <?php endif; ?>

    <?php if ($order->needsAnswer()): ?>
        <form class="card question" method="post">
            <h2>Did you receive this order?</h2>
            <p>It should arrive today. If you do not answer today, it will be marked as Delayed.</p>
            <button class="btn btn-success" name="received" value="yes">Yes, I received it</button>
            <button class="btn btn-danger" name="received" value="no"
                    onclick="return confirm('Mark this order as Delayed? This cannot be changed later.')">No</button>
        </form>
    <?php endif; ?>

    <div class="card order-items">
        <h2>Items</h2>
        <?php foreach ($order->getItems() as $item): ?>
            <p><?= e($item->getElectronic()->getName()) ?> <span>x<?= $item->getQuantity() ?></span></p>
        <?php endforeach; ?>
        <p class="total">Total with tax and delivery (JD) <span><?= number_format($order->calculateTotal(), 2) ?></span></p>
        <p>Delivery address <span><?= e($order->getDeliveryAddress()) ?></span></p>
    </div>

    <?php if ($status === OrderStatus::PENDING): ?>
        <!-- confirm() asks first, and the form is only sent if the customer presses OK -->
        <form class="cancel-row" method="post" onsubmit="return confirm('Cancel this order?')">
            <button class="btn btn-danger" name="cancel">Cancel Order</button>
            <span>You can cancel only while it is Pending</span>
        </form>
    <?php endif; ?>
</main>
<?php require 'includes/footer.php'; ?>
