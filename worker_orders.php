<?php
require 'includes/start.php';

$user = new StoreWorker($pdo);
requireLogin($user);

// Marks late orders as Delayed, and gives waiting orders a driver if one is free now.
Order::updateAll($pdo);

// Each tab in the sidebar shows the orders with these statuses.
$tabs = [
    'incoming' => ['title' => 'Incoming Orders', 'statuses' => [OrderStatus::PENDING]],
    'confirmed' => ['title' => 'Confirmed Orders', 'statuses' => [OrderStatus::CONFIRMED]],
    'prepared' => ['title' => 'Prepared Orders', 'statuses' => [OrderStatus::PREPARED, OrderStatus::SHIPPING]],
];
$tab = $_GET['tab'] ?? 'incoming';
if (!isset($tabs[$tab])) { $tab = 'incoming'; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $order = $user->viewOrder($_POST['order_id'] ?? '');
    $action = $_POST['action'] ?? '';
    $done = false;

    if ($order && $action === 'confirm') {
        $done = $user->confirmOrder($order);
        $_SESSION['message'] = 'The order is confirmed. Pack its items, then mark it as prepared.';
        $tab = 'confirmed';
    } elseif ($order && $action === 'reject') {
        $done = $user->rejectOrder($order);
        $_SESSION['message'] = 'The order was rejected, and the customer will see it as cancelled.';
    } elseif ($order && $action === 'prepared') {
        $done = $user->markPrepared($order);
        Order::assignWaitingOrders($pdo);
        $_SESSION['message'] = 'The order is prepared.';
        $tab = 'prepared';
    }

    if (!$done) {
        unset($_SESSION['message']);
        $_SESSION['error'] = 'This order was already changed, so nothing was done.';
    }

    // After a rejection there is no order left to show, so the list opens without one selected.
    $link = ['tab' => $tab];
    if ($done && $action !== 'reject') { $link['id'] = $order->getOrderId(); }
    redirect('worker_orders.php?' . http_build_query($link));
}

// The messages are shown once, then removed from the session.
$message = $_SESSION['message'] ?? '';
$error = $_SESSION['error'] ?? '';
unset($_SESSION['message'], $_SESSION['error']);

// Show the details of the order that was clicked, or of the first one in the list.
$orders = $user->viewOrders($tabs[$tab]['statuses']);
$selected = $orders[0] ?? null;
foreach ($orders as $order) {
    if ($order->getOrderId() === ($_GET['id'] ?? '')) { $selected = $order; }
}

$title = $tabs[$tab]['title'];
$page = 'worker_orders.php?tab=' . $tab;
require 'includes/worker_header.php';
?>
<main class="content">
    <div class="title-row">
        <h1><?= $title ?></h1>
        <span>Store: <?= e($user->getStore()->getName()) ?></span>
    </div>

    <?php if ($message !== ''): ?>
        <p class="success" role="status"><?= e($message) ?></p>
    <?php endif; ?>
    <?php if ($error !== ''): ?>
        <p class="error" role="alert"><?= e($error) ?></p>
    <?php endif; ?>

    <?php if (!$selected): ?>
        <p>There are no orders here right now.</p>
    <?php else: ?>
        <div class="worker-orders">
            <div class="order-list">
                <?php foreach ($orders as $order): ?>
                    <a class="<?= $order === $selected ? 'selected' : '' ?>"
                       href="worker_orders.php?tab=<?= $tab ?>&amp;id=<?= urlencode($order->getOrderId()) ?>">
                        <span>
                            <strong>#<?= e($order->getOrderId()) ?></strong><br>
                            <?= $order->countItems() ?> <?= $order->countItems() === 1 ? 'item' : 'items' ?> &middot; <?= $order->getCreatedAt()->format('j M, H:i') ?>
                        </span>
                        <span class="status"><?= $tab === 'incoming' ? 'New' : $order->getStatus()->value ?></span>
                    </a>
                <?php endforeach; ?>
            </div>

            <div class="card order-details">
                <h2>Order #<?= e($selected->getOrderId()) ?> details</h2>
                <?php foreach ($selected->getItems() as $item): ?>
                    <p>
                        <strong><?= e($item->getElectronic()->getName()) ?></strong><br>
                        ID: <?= e($item->getElectronic()->getElectronicId()) ?> &middot; quantity: <?= $item->getQuantity() ?>
                    </p>
                <?php endforeach; ?>

                <?php if ($selected->getStatus() === OrderStatus::PREPARED): ?>
                    <p class="hint">Every driver is busy. The first one to be free will get this order.</p>
                <?php elseif ($selected->getStatus() === OrderStatus::SHIPPING): ?>
                    <p>Driver: <strong><?= e($selected->getDriverName()) ?></strong>, <?= e($selected->getDriverPhone()) ?></p>
                <?php endif; ?>

                <form class="order-actions" method="post">
                    <input type="hidden" name="order_id" value="<?= e($selected->getOrderId()) ?>">
                    <?php if ($selected->getStatus() === OrderStatus::PENDING): ?>
                        <button class="btn btn-success" name="action" value="confirm">Confirm</button>
                        <!-- confirm() asks first, and the form is only sent if the worker presses OK -->
                        <button class="btn btn-danger" name="action" value="reject"
                                onclick="return confirm('Reject this order?')">Reject</button>
                    <?php elseif ($selected->getStatus() === OrderStatus::CONFIRMED): ?>
                        <button class="btn btn-main" name="action" value="prepared">Prepared</button>
                    <?php endif; ?>
                </form>
            </div>
        </div>
    <?php endif; ?>
</main>
<script>
    // Refresh every 30 seconds, so new orders show up on their own.
    setTimeout(() => location.reload(), 30000);
</script>
<?php require 'includes/footer.php'; ?>
