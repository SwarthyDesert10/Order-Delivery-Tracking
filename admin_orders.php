<?php
require 'includes/start.php';

$user = new Admin($pdo);
requireLogin($user);

Order::updateAll($pdo); // marks late orders as Delayed first

$search = trim($_GET['search'] ?? '');
$from = $_GET['from'] ?? '';
$to = $_GET['to'] ?? '';
$error = '';

// The page shows either the results of a search, or a report. Without any dates, the report has every order.
if ($search !== '') {
    $orders = $user->searchOrders(ltrim($search, '#')); // the # is only shown on the pages, and is not in the database
} else {
    // Dates are sent like 2026-12-25, so comparing them as text also compares them as dates.
    if ($from !== '' && $to !== '' && $from > $to) {
        $error = 'The From date must be before the To date.';
        $from = $to = '';
    }
    $report = $user->generateReport($from, $to);
    $orders = $report['orders'];
}

$title = 'Orders';
$page = 'admin_orders.php';
require 'includes/admin_header.php';
?>
<main class="content">
    <h1><?= $search === '' ? 'Orders' : 'Results for "' . e($search) . '"' ?></h1>

    <?php if ($error !== ''): ?>
        <p class="error" role="alert"><?= e($error) ?></p>
    <?php endif; ?>

    <?php if ($search !== ''): ?>
        <p><a href="admin_orders.php">Show all orders</a></p>
    <?php else: ?>
        <form class="report-form">
            <label for="from">From</label>
            <input id="from" name="from" type="date" value="<?= e($from) ?>">
            <label for="to">To</label>
            <input id="to" name="to" type="date" value="<?= e($to) ?>">
            <button class="btn btn-main">Generate Report</button>
        </form>
        <p class="hint report-hint">The dates are for the estimated delivery. Leave both empty to see every order.</p>

        <div class="report">
            <div class="card pending"><strong><?= $report['counts']['pending'] ?></strong> Pending</div>
            <div class="card delayed"><strong><?= $report['counts']['delayed'] ?></strong> Delayed</div>
            <div class="card completed"><strong><?= $report['counts']['completed'] ?></strong> Completed</div>
            <div class="card cancelled"><strong><?= $report['counts']['cancelled'] ?></strong> Cancelled</div>
        </div>
    <?php endif; ?>

    <?php if (!$orders): ?>
        <p>No orders found.</p>
    <?php else: ?>
        <div class="table-scroll">
            <table>
                <tr><th>Order</th><th>Customer</th><th>Store</th><th>Driver</th><th>Est. date</th><th>Status</th><th></th></tr>
                <?php foreach ($orders as $order): ?>
                    <?php $status = $order->getStatus()->value; ?>
                    <tr>
                        <td>#<?= e($order->getOrderId()) ?></td>
                        <td><?= e($order->getCustomerName()) ?></td>
                        <td><?= e($order->getStoreName()) ?></td>
                        <!-- ?: shows a dash if the order has no driver yet, and ?? does the same for the date -->
                        <td><?= e($order->getDriverName() ?: '–') ?></td>
                        <td><?= $order->getEstimatedArrival()?->format('j M') ?? '–' ?></td>
                        <td><span class="status <?= strtolower($status) ?>"><?= $status ?></span></td>
                        <td><a class="btn btn-outline btn-small"
                               href="admin_order.php?id=<?= urlencode($order->getOrderId()) ?>">View</a></td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>
    <?php endif; ?>
</main>
<?php require 'includes/footer.php'; ?>
