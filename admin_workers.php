<?php
require 'includes/start.php';

$user = new Admin($pdo);
requireLogin($user);

$errors = [];
$name = $phone = $email = $storeId = '';
$action = $_POST['action'] ?? '';

if ($action === 'add') {
    $name = trim($_POST['name'] ?? '');
    $phone = str_replace(' ', '', $_POST['phone'] ?? ''); // saved without spaces
    $email = trim($_POST['email'] ?? '');
    $storeId = $_POST['store_id'] ?? '';
    $password = $_POST['password'] ?? '';

    $store = $user->getStore($storeId);
    $errors = Admin::checkPerson($name, $phone, $email);
    if (!$store) { $errors[] = 'Choose a store.'; }
    if (strlen($password) < 8) { $errors[] = 'The password must be at least 8 characters.'; }

    if (!$errors) {
        if ($user->addWorker($store, $name, $phone, $email, $password)) {
            $_SESSION['message'] = $name . ' was added, and can log in now.';
            redirect('admin_workers.php');
        }
        $errors[] = 'Another worker already has this email or phone number.';
    }
} elseif ($action !== '') {
    // Activate, Deactivate, or Delete
    $worker = $user->getWorker($_POST['id'] ?? '');
    if ($worker && $action === 'toggle') {
        $user->toggleUserActive($worker);
        $_SESSION['message'] = $worker->getName() . ($worker->isActive() ? ' was activated.' : ' was deactivated.');
    } elseif ($worker && $action === 'delete') {
        $user->deleteWorker($worker);
        $_SESSION['message'] = $worker->getName() . ' was deleted.';
    }
    redirect('admin_workers.php');
}

$search = trim($_GET['search'] ?? '');
$workers = $user->searchWorkers($search);

$title = 'Store Workers';
$page = 'admin_workers.php';
require 'includes/admin_header.php';
?>
<main class="content">
    <h1><?= $search === '' ? 'Store Workers' : 'Results for "' . e($search) . '"' ?></h1>
    <?php require 'includes/messages.php'; ?>

    <details class="add" <?= $action === 'add' ? 'open' : '' ?>>
        <summary class="btn btn-main">+ Add Worker</summary>
        <form class="card" method="post">
            <label for="name">Name</label>
            <input id="name" name="name" value="<?= e($name) ?>" maxlength="32" required>
            <label for="store_id">Store</label>
            <select id="store_id" name="store_id" required>
                <option value="">Choose a store</option>
                <?php foreach ($user->searchStores('') as $store): ?>
                    <option value="<?= e($store->getStoreId()) ?>"
                        <?= $store->getStoreId() === $storeId ? 'selected' : '' ?>><?= e($store->getName()) ?></option>
                <?php endforeach; ?>
            </select>
            <label for="phone">Phone</label>
            <input id="phone" name="phone" type="tel" value="<?= e($phone) ?>" placeholder="07X XXX XXXX" required>
            <label for="email">Email</label>
            <input id="email" name="email" type="email" value="<?= e($email) ?>" maxlength="64" autocomplete="off" required>
            <label for="password">Password</label>
            <input id="password" name="password" type="password" placeholder="At least 8 characters"
                   minlength="8" autocomplete="new-password" required>
            <button class="btn btn-main" name="action" value="add">Save Worker</button>
        </form>
    </details>

    <?php if (!$workers): ?>
        <p>No workers found.</p>
    <?php else: ?>
        <div class="table-scroll">
            <table>
                <tr><th>Name</th><th>Phone</th><th>Store</th><th>Status</th><th></th></tr>
                <?php foreach ($workers as $worker): ?>
                    <tr>
                        <td><strong><?= e($worker->getName()) ?></strong></td>
                        <td><?= e($worker->getPhoneNumber()) ?></td>
                        <td><?= e($worker->getStore()->getName()) ?></td>
                        <?php
                        $id = $worker->getUserId();
                        $active = $worker->isActive();
                        $deleteQuestion = 'Delete this worker?';
                        require 'includes/admin_buttons.php';
                        ?>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>
    <?php endif; ?>
</main>
<?php require 'includes/footer.php'; ?>
