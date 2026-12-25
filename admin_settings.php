<?php
require 'includes/start.php';

$user = new Admin($pdo);
requireLogin($user);

$settings = new AppSettings($pdo);
$errors = [];
$fee = number_format($settings->getDeliveryFee(), 2, '.', '');
$tax = $settings->getTaxPercent();
$days = $settings->getDeliveryDays();
$maxOrders = $settings->getMaxDriverOrders();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fee = trim($_POST['fee'] ?? '');
    $tax = trim($_POST['tax'] ?? '');
    $days = trim($_POST['days'] ?? '');
    $maxOrders = trim($_POST['max_orders'] ?? '');

    // is_numeric() accepts numbers like 1.50, and ctype_digit() only accepts whole numbers.
    if (!is_numeric($fee) || $fee < 0 || $fee > 100) { $errors[] = 'The delivery fee must be from 0 to 100.'; }
    if (!is_numeric($tax) || $tax < 0 || $tax > 100) { $errors[] = 'The tax must be from 0 to 100.'; }
    if (!ctype_digit($days) || $days < 1 || $days > 30) { $errors[] = 'The delivery days must be from 1 to 30.'; }
    if (!ctype_digit($maxOrders) || $maxOrders < 1 || $maxOrders > 50) {
        $errors[] = 'The maximum orders per driver must be from 1 to 50.';
    }

    if (!$errors) {
        $settings->change(round((float) $fee, 2), round((float) $tax, 2), (int) $days, (int) $maxOrders);
        $user->updateSettings($settings);
        $_SESSION['message'] = 'The settings were saved. Orders that were already placed keep their fee and tax.';
        redirect('admin_settings.php');
    }
}

$title = 'Settings';
$page = 'admin_settings.php';
require 'includes/admin_header.php';
?>
<main class="content">
    <h1>Settings</h1>
    <?php require 'includes/messages.php'; ?>

    <form class="card settings" method="post">
        <label for="fee">Delivery fee (JD)</label>
        <input id="fee" name="fee" type="number" min="0" max="100" step="0.01" value="<?= e($fee) ?>" required>
        <span>Added once to every order</span>

        <label for="tax">Tax (%)</label>
        <input id="tax" name="tax" type="number" min="0" max="100" step="0.01" value="<?= e($tax) ?>" required>
        <span>Charged on the items only</span>

        <label for="days">Delivery days</label>
        <input id="days" name="days" type="number" min="1" max="30" value="<?= e($days) ?>" required>
        <span>Counted from the day it ships</span>

        <label for="max_orders">Max active orders per driver</label>
        <input id="max_orders" name="max_orders" type="number" min="1" max="50" value="<?= e($maxOrders) ?>" required>
        <span>A full driver gets no new orders</span>

        <button class="btn btn-main">Save Settings</button>
    </form>
</main>
<?php require 'includes/footer.php'; ?>
