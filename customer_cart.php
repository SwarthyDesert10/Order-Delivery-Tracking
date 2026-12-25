<?php
require 'includes/start.php';

$user = new Customer($pdo);
requireLogin($user);

$errors = [];
$phone = $user->getPhoneNumber();
$address = $user->getDeliveryAddress();

// Changing a quantity, or removing an item (its button sends a quantity of 0)
if (isset($_POST['electronic_id'])) {
    $user->updateCart($_POST['electronic_id'], (int) ($_POST['quantity'] ?? 1));
    redirect('customer_cart.php');
}

if (isset($_POST['place_order'])) {
    $phone = str_replace(' ', '', $_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $errors = Customer::checkContact($phone, $address);
}

$settings = new AppSettings($pdo);
$store = $user->getCartStore();
$order = $store ? $user->prepareOrder($store, $settings, $address) : null;

// If the store was closed, or stopped selling everything in the cart, there is nothing left to order.
if (!$order || !$order->getItems()) {
    $user->clearCart();
    $order = null;
}

if (isset($_POST['place_order']) && $order && !$errors) {
    // The form sends the total that the customer saw. If a price or fee changed since then, show the new one first.
    if (($_POST['total'] ?? '') !== number_format($order->calculateTotal(), 2, '.', '')) {
        $errors[] = 'The total has changed. Check it, then place the order again.';
    } elseif (!$user->updateContact($phone, $address)) {
        $errors[] = 'This phone number is used by another account.';
    } else {
        $user->placeOrder($order);
        $_SESSION['message'] = 'Your order was placed. It is Pending until the store confirms it.';
        redirect('customer_order.php?id=' . $order->getOrderId());
    }
}

$title = 'Cart & Checkout';
$page = 'customer_stores.php';
require 'includes/customer_header.php';
?>
<main class="content">
    <h1>Cart &amp; Checkout</h1>

    <?php foreach ($errors as $error): ?>
        <p class="error" role="alert"><?= e($error) ?></p>
    <?php endforeach; ?>

    <?php if (!$order): ?>
        <p>Your cart is empty. <a href="customer_stores.php">Browse stores</a></p>
    <?php else: ?>
        <div class="cart">
            <div>
                <p>From <a href="customer_store.php?id=<?= urlencode($store->getStoreId()) ?>"><?= e($store->getName()) ?></a></p>
                <table>
                    <tr><th>Item</th><th>Qty</th><th class="number">Price</th><th></th></tr>
                    <?php foreach ($order->getItems() as $item): ?>
                        <?php $id = $item->getElectronic()->getElectronicId(); $name = $item->getElectronic()->getName(); ?>
                        <tr>
                            <td><?= e($name) ?></td>
                            <td>
                                <!-- Changing the number sends the form right away -->
                                <form method="post">
                                    <input type="hidden" name="electronic_id" value="<?= e($id) ?>">
                                    <input class="cart-quantity" name="quantity" type="number" min="1" max="99" required
                                           value="<?= $item->getQuantity() ?>" onchange="this.form.requestSubmit()"
                                           aria-label="Quantity of <?= e($name) ?>">
                                </form>
                            </td>
                            <td class="number"><?= number_format($item->getSubtotal(), 2) ?></td>
                            <td>
                                <form method="post">
                                    <input type="hidden" name="electronic_id" value="<?= e($id) ?>">
                                    <button class="remove" name="quantity" value="0" aria-label="Remove <?= e($name) ?>">&times;</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </table>

                <form id="checkout" method="post">
                    <input type="hidden" name="total" value="<?= number_format($order->calculateTotal(), 2, '.', '') ?>">
                    <label for="address">Delivery address</label>
                    <input id="address" name="address" value="<?= e($address) ?>" maxlength="256" required>
                    <label for="phone">Contact phone</label>
                    <input id="phone" name="phone" type="tel" value="<?= e($phone) ?>" required>
                    <p class="hint">Changes here are also saved to your profile.</p>
                </form>
            </div>

            <div>
                <div class="card summary">
                    <h2>Summary</h2>
                    <p>Subtotal <span><?= number_format($order->getSubtotal(), 2) ?></span></p>
                    <p>Tax (<?= $settings->getTaxPercent() ?>%) <span><?= number_format($order->getTaxAmount(), 2) ?></span></p>
                    <p>Delivery fee <span><?= number_format($order->getDeliveryFee(), 2) ?></span></p>
                    <p class="total">Total (JD) <span><?= number_format($order->calculateTotal(), 2) ?></span></p>
                </div>
                <!-- form="checkout" makes this button send the address form, even though it is outside of it -->
                <button class="btn btn-main" form="checkout" name="place_order">Place Order</button>
            </div>
        </div>
    <?php endif; ?>
</main>
<?php require 'includes/footer.php'; ?>
