<?php
require 'includes/start.php';

$user = new Admin($pdo);
requireLogin($user);

$errors = [];
$name = $phone = $email = '';
$action = $_POST['action'] ?? '';

if ($action === 'add') {
    $name = trim($_POST['name'] ?? '');
    $phone = str_replace(' ', '', $_POST['phone'] ?? ''); // saved without spaces
    $email = trim($_POST['email'] ?? '');
    $errors = Admin::checkPerson($name, $phone, $email);

    if (!$errors) {
        $driver = new DeliveryDriver([
            'id' => uniqid('D'), 'name' => $name, 'phone' => $phone, 'email' => $email, 'is_active' => 1, 'active_jobs' => 0,
        ]);
        if ($user->addDriver($driver)) {
            $_SESSION['message'] = $name . ' was added.';
            redirect('admin_drivers.php');
        }
        $errors[] = 'Another driver already has this email or phone number.';
    }
} elseif ($action !== '') {
    // Activate, Deactivate, or Delete
    $driver = $user->getDriver($_POST['id'] ?? '');
    if ($driver && $action === 'toggle') {
        $user->toggleDriverActive($driver);
        $_SESSION['message'] = $driver->getName() . ($driver->isActive() ? ' was deactivated.' : ' was activated.');
    } elseif ($driver && $action === 'delete') {
        if ($user->deleteDriver($driver)) {
            $_SESSION['message'] = $driver->getName() . ' was deleted.';
        } else {
            $_SESSION['error'] = $driver->getName() . ' has orders, so they cannot be deleted. Deactivate them instead.';
        }
    }
    redirect('admin_drivers.php');
}

// Counts the orders of every driver again, and gives waiting orders to a driver who was just added or activated.
Order::updateAll($pdo);

$search = trim($_GET['search'] ?? '');
$drivers = $user->searchDrivers($search);
$settings = new AppSettings($pdo);

$title = 'Delivery Drivers';
$page = 'admin_drivers.php';
require 'includes/admin_header.php';
?>
<main class="content">
    <h1><?= $search === '' ? 'Delivery Drivers' : 'Results for "' . e($search) . '"' ?></h1>
    <?php require 'includes/messages.php'; ?>

    <details class="add" <?= $action === 'add' ? 'open' : '' ?>>
        <summary class="btn btn-main">+ Add Driver</summary>
        <form class="card" method="post">
            <label for="name">Name</label>
            <input id="name" name="name" value="<?= e($name) ?>" maxlength="32" required>
            <label for="phone">Phone</label>
            <input id="phone" name="phone" type="tel" value="<?= e($phone) ?>" placeholder="07X XXX XXXX" required>
            <label for="email">Email</label>
            <input id="email" name="email" type="email" value="<?= e($email) ?>" maxlength="64" required>
            <button class="btn btn-main" name="action" value="add">Save Driver</button>
        </form>
    </details>

    <?php if (!$drivers): ?>
        <p>No drivers found.</p>
    <?php else: ?>
        <div class="table-scroll">
            <table>
                <tr><th>Name</th><th>Phone</th><th>Orders</th><th>Status</th><th></th></tr>
                <?php foreach ($drivers as $driver): ?>
                    <tr>
                        <td><strong><?= e($driver->getName()) ?></strong></td>
                        <td><?= e($driver->getPhoneNumber()) ?></td>
                        <td><?= $driver->getActiveOrders() ?> / <?= $settings->getMaxDriverOrders() ?></td>
                        <?php
                        $id = $driver->getDriverId();
                        $active = $driver->isActive();
                        $deleteQuestion = 'Delete this driver?';
                        require 'includes/admin_buttons.php';
                        ?>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>
    <?php endif; ?>
</main>
<?php require 'includes/footer.php'; ?>
