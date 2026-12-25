<?php
require 'includes/start.php';

$user = new Customer($pdo);
requireLogin($user);

// The search box sends the text in the link, such as customer_stores.php?search=volt
$search = trim($_GET['search'] ?? '');
$stores = $user->browseStores($search);

$title = 'Stores';
$page = 'customer_stores.php';
require 'includes/customer_header.php';
?>
<main class="content">
    <h1><?= $search === '' ? 'Stores near you' : 'Results for "' . e($search) . '"' ?></h1>

    <?php if (!$stores): ?>
        <p>No stores found. <a href="customer_stores.php">Show all stores</a></p>
    <?php endif; ?>

    <div class="store-grid">
        <?php foreach ($stores as $store): ?>
            <div class="card store-card">
                <img src="<?= $store->getIcon() ?>" alt="">
                <h2><?= e($store->getName()) ?></h2>
                <p><?= e($store->getAddress()) ?></p>
                <a class="btn btn-outline btn-small"
                   href="customer_store.php?id=<?= urlencode($store->getStoreId()) ?>">View</a>
            </div>
        <?php endforeach; ?>
    </div>
</main>
<?php require 'includes/footer.php'; ?>
