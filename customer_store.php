<?php
require 'includes/start.php';

$user = new Customer($pdo);
requireLogin($user);

$store = $user->openStore($_GET['id'] ?? '');
if (!$store) { redirect('customer_stores.php'); }

// This is not called $search because customer_header.php uses that name for the store search.
$itemSearch = trim($_GET['item'] ?? '');
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['clear_cart'])) {
        $user->clearCart();
        $_SESSION['message'] = 'Your cart is empty now.';
    } else {
        // The item and quantity are checked again here, since a request can be sent without using our page.
        $item = $store->getItem($pdo, $_POST['electronic_id'] ?? '');
        $quantity = filter_var($_POST['quantity'] ?? '', FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1, 'max_range' => 99]]);

        if (!$item) {
            $error = 'This store does not sell this item anymore.';
        } elseif (!$quantity) {
            $error = 'The quantity must be from 1 to 99.';
        } elseif (!$user->addToCart($store, $item, $quantity)) {
            $error = 'Your cart has items from another store. Order them first, or empty the cart.';
        } else {
            $_SESSION['message'] = $quantity . ' x ' . $item->getElectronic()->getName() . ' added to your cart.';
        }
    }

    // Opening the page again means that refreshing it does not add the item twice.
    if ($error === '') {
        redirect('customer_store.php?' . http_build_query(['id' => $store->getStoreId(), 'item' => $itemSearch]));
    }
}

// The message is shown once, then removed from the session.
$message = $_SESSION['message'] ?? '';
unset($_SESSION['message']);

$items = $store->getItems($pdo, $itemSearch);

$title = $store->getName();
$page = 'customer_stores.php';
require 'includes/customer_header.php';
?>
<main class="content">
    <h1><?= e($store->getName()) ?></h1>

    <?php if ($message !== ''): ?>
        <p class="success" role="status"><?= e($message) ?></p>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
        <div class="error" role="alert">
            <?= e($error) ?>
            <?php if (!empty($_SESSION['cart'])): ?>
                <form method="post"><button class="btn btn-danger btn-small" name="clear_cart">Empty Cart</button></form>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <form class="item-search">
        <input type="hidden" name="id" value="<?= e($store->getStoreId()) ?>">
        <input name="item" type="search" value="<?= e($itemSearch) ?>"
               placeholder="Search by name or part ID" aria-label="Search items">
    </form>

    <?php if (!$items): ?>
        <p>No items found.</p>
    <?php endif; ?>

    <?php foreach ($items as $item): ?>
        <?php $electronic = $item->getElectronic(); ?>
        <form class="card item-card" method="post">
            <img src="<?= e($electronic->getPicture()) ?>" alt="">
            <div class="item-name">
                <h2><?= e($electronic->getName()) ?></h2>
                <p>ID: <?= e($electronic->getElectronicId()) ?></p>
            </div>
            <strong class="price">JD <?= number_format($item->getPrice(), 2) ?></strong>

            <input type="hidden" name="electronic_id" value="<?= e($electronic->getElectronicId()) ?>">
            <!-- stepDown() and stepUp() change the number, and stop at the min and max -->
            <div class="quantity">
                <button type="button" aria-label="Less" onclick="this.nextElementSibling.stepDown()">&minus;</button>
                <input name="quantity" type="number" value="1" min="1" max="99" aria-label="Quantity" required>
                <button type="button" aria-label="More" onclick="this.previousElementSibling.stepUp()">+</button>
            </div>

            <div class="item-buttons">
                <button class="btn btn-main btn-small" type="submit">Add</button>
                <a class="btn btn-outline btn-small" href="customer_review.php?<?= e(http_build_query(
                    ['store' => $store->getStoreId(), 'item' => $electronic->getElectronicId()])) ?>">Review</a>
            </div>
        </form>
    <?php endforeach; ?>
</main>
<?php require 'includes/footer.php'; ?>
