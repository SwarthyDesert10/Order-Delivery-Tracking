<?php
require 'includes/start.php';

$user = new Admin($pdo);
requireLogin($user);

$errors = [];
$name = $address = $phone = '';
$action = $_POST['action'] ?? '';

if ($action === 'add') {
    $name = trim($_POST['name'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $phone = str_replace(' ', '', $_POST['phone'] ?? ''); // saved without spaces

    if ($name === '' || mb_strlen($name) > 64) { $errors[] = 'Enter a name (up to 64 characters).'; }
    if ($address === '' || mb_strlen($address) > 256) { $errors[] = 'Enter a location (up to 256 characters).'; }
    // Stores can have a landline (06 555 0101) or a mobile number (079 123 4567).
    if (!preg_match('/^0[0-9]{8,9}$/D', $phone)) { $errors[] = 'Enter a phone number, such as 06 555 0101.'; }

    if (!$errors) {
        $store = new Store([
            'id' => uniqid('S'), 'name' => $name, 'physical_location' => $address, 'phone' => $phone, 'is_active' => 1,
        ]);
        if ($user->addStore($store)) {
            $_SESSION['message'] = $name . ' was added.';
            redirect('admin_stores.php');
        }
        $errors[] = 'Another store already has this phone number.';
    }
} elseif ($action !== '') {
    // Activate, Deactivate, or Delete
    $store = $user->getStore($_POST['id'] ?? '');
    if ($store && $action === 'toggle') {
        $user->toggleStoreActive($store);
        $_SESSION['message'] = $store->getName() . ($store->isActive() ? ' was deactivated.' : ' was activated.');
    } elseif ($store && $action === 'delete') {
        if ($user->deleteStore($store)) {
            $_SESSION['message'] = $store->getName() . ' was deleted.';
        } else {
            $_SESSION['error'] = $store->getName() . ' has orders, so it cannot be deleted. Deactivate it instead.';
        }
    }
    redirect('admin_stores.php');
}

$search = trim($_GET['search'] ?? '');
$stores = $user->searchStores($search);

$title = 'Stores';
$page = 'admin_stores.php';
require 'includes/admin_header.php';
?>
<main class="content">
    <h1><?= $search === '' ? 'Stores' : 'Results for "' . e($search) . '"' ?></h1>
    <?php require 'includes/messages.php'; ?>

    <!-- <details> opens and closes when its summary is clicked, without any JavaScript -->
    <details class="add" <?= $action === 'add' ? 'open' : '' ?>>
        <summary class="btn btn-main">+ Add Store</summary>
        <form class="card" method="post">
            <label for="name">Name</label>
            <input id="name" name="name" value="<?= e($name) ?>" maxlength="64" required>
            <label for="address">Location</label>
            <input id="address" name="address" value="<?= e($address) ?>" placeholder="Abdali, Amman" maxlength="256" required>
            <label for="phone">Phone</label>
            <input id="phone" name="phone" type="tel" value="<?= e($phone) ?>" placeholder="06 555 0101" required>
            <button class="btn btn-main" name="action" value="add">Save Store</button>
        </form>
    </details>

    <?php if (!$stores): ?>
        <p>No stores found.</p>
    <?php else: ?>
        <div class="table-scroll">
            <table>
                <tr><th>Name</th><th>Location</th><th>Phone</th><th>Status</th><th></th></tr>
                <?php foreach ($stores as $store): ?>
                    <tr>
                        <td><strong><?= e($store->getName()) ?></strong></td>
                        <td><?= e($store->getAddress()) ?></td>
                        <td><?= e($store->getPhoneNumber()) ?></td>
                        <?php
                        $id = $store->getStoreId();
                        $active = $store->isActive();
                        $deleteQuestion = 'Delete this store, with its workers, items, and reviews?';
                        require 'includes/admin_buttons.php';
                        ?>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>
    <?php endif; ?>
</main>
<?php require 'includes/footer.php'; ?>
