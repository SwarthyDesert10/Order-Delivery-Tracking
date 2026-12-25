<?php
require 'includes/start.php';

$user = new Admin($pdo);
requireLogin($user);

// Customers register themselves, so the admin can only activate and deactivate them.
if (($_POST['action'] ?? '') === 'toggle') {
    $customer = $user->getCustomer($_POST['id'] ?? '');
    if ($customer) {
        $user->toggleUserActive($customer);
        $_SESSION['message'] = $customer->getName() . ($customer->isActive() ? ' was activated.' : ' was deactivated.');
    }
    redirect('admin_customers.php');
}

$search = trim($_GET['search'] ?? '');
$customers = $user->searchCustomers($search);
$orderCounts = $user->countCustomerOrders();

$title = 'Customers';
$page = 'admin_customers.php';
require 'includes/admin_header.php';
?>
<main class="content">
    <h1><?= $search === '' ? 'Customers' : 'Results for "' . e($search) . '"' ?></h1>
    <?php require 'includes/messages.php'; ?>

    <?php if (!$customers): ?>
        <p>No customers found.</p>
    <?php else: ?>
        <div class="table-scroll">
            <table>
                <tr><th>Name</th><th>Phone</th><th>Orders</th><th>Status</th><th></th></tr>
                <?php foreach ($customers as $customer): ?>
                    <tr>
                        <td><strong><?= e($customer->getName()) ?></strong></td>
                        <td><?= e($customer->getPhoneNumber()) ?></td>
                        <td><?= $orderCounts[$customer->getUserId()] ?? 0 ?></td>
                        <?php
                        $id = $customer->getUserId();
                        $active = $customer->isActive();
                        $deleteQuestion = null; // no Delete button
                        require 'includes/admin_buttons.php';
                        ?>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>
    <?php endif; ?>
</main>
<?php require 'includes/footer.php'; ?>
