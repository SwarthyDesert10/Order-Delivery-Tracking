<?php
class Customer extends User {
    private string $deliveryAddress = '';

    public function __construct(PDO $pdo) { parent::__construct($pdo, UserRole::CUSTOMER); }
    protected function getTable(): string { return 'Customer'; }
    public function getHomePage(): string { return 'customer_stores.php'; }
    protected function fill(array $row): void {
        parent::fill($row);
        $this->deliveryAddress = $row['address'];
    }

    public function register(string $name, string $phone, string $email, string $password, string $address): bool {
        $stmt = $this->pdo->prepare(
            'INSERT INTO Customer (id, name, address, phone, email, password_hash) VALUES (?, ?, ?, ?, ?, ?)'
        );

        try {
            $stmt->execute([
                uniqid('C'), // a unique ID that starts with C
                $name,
                $address,
                $phone,
                $email,
                password_hash($password, PASSWORD_DEFAULT),
            ]);
        } catch (PDOException $error) {
            // 23000 means a unique column already has this value.
            if ($error->getCode() === '23000') {
                return false;
            }
            throw $error;
        }

        return true;
    }

    // Returns the active stores as Store objects. An empty search returns all of them.
    public function browseStores(string $search = ''): array {
        // % means "any text", so this finds the search anywhere in the name or address.
        // addcslashes makes a % or _ that the customer typed count as a normal character.
        $like = '%' . addcslashes($search, '%_\\') . '%';

        $stmt = $this->pdo->prepare(
            'SELECT * FROM Store WHERE is_active = 1 AND (name LIKE ? OR physical_location LIKE ?) ORDER BY name'
        );
        $stmt->execute([$like, $like]);

        $stores = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) { $stores[] = new Store($row); }
        return $stores;
    }

    // Returns one store, or null if it does not exist or is deactivated.
    public function openStore(string $storeId): ?Store {
        $stmt = $this->pdo->prepare('SELECT * FROM Store WHERE id = ? AND is_active = 1');
        $stmt->execute([$storeId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? new Store($row) : null;
    }

    // The cart is kept in the session: cart_store is the store's ID, and cart is a list of
    // electronic ID => quantity, such as ['ARD-UNO-R3' => 2]. Prices are not kept in it,
    // so the cart always uses the current price from the database.
    // Returns false if the cart already has items from another store.
    public function addToCart(Store $store, StoreItem $item, int $quantity): bool {
        $cart = $_SESSION['cart'] ?? [];
        if ($cart && $_SESSION['cart_store'] !== $store->getStoreId()) { return false; }

        // Adding an item that is already in the cart raises its quantity, up to 99.
        $id = $item->getElectronic()->getElectronicId();
        $cart[$id] = min(99, ($cart[$id] ?? 0) + $quantity);

        $_SESSION['cart'] = $cart;
        $_SESSION['cart_store'] = $store->getStoreId();
        return true;
    }

    public function clearCart(): void { unset($_SESSION['cart'], $_SESSION['cart_store']); }

    // Changes the quantity of an item that is in the cart. A quantity of 0 removes it.
    public function updateCart(string $electronicId, int $quantity): void {
        if (!isset($_SESSION['cart'][$electronicId])) { return; }

        $_SESSION['cart'][$electronicId] = min(99, $quantity);
        if ($quantity < 1) { unset($_SESSION['cart'][$electronicId]); }
    }

    // Returns the store that the cart belongs to, or null if the cart is empty or the store was closed.
    public function getCartStore(): ?Store {
        return empty($_SESSION['cart']) ? null : $this->openStore($_SESSION['cart_store']);
    }

    // Returns the cart as OrderItem objects, with the prices that the store has right now.
    public function getCart(Store $store): array {
        $cart = [];
        $orderItems = [];
        foreach ($store->getItems($this->pdo) as $item) {
            $id = $item->getElectronic()->getElectronicId();
            if (isset($_SESSION['cart'][$id])) {
                $cart[$id] = $_SESSION['cart'][$id];
                $orderItems[] = new OrderItem($item->getElectronic(), $cart[$id], $item->getPrice());
            }
        }

        $_SESSION['cart'] = $cart; // this drops anything that the store stopped selling
        return $orderItems;
    }

    // Turns the cart into an Order with its tax and delivery fee, but does not save it yet.
    // The checkout shows this order, so what the customer sees is exactly what gets saved.
    public function prepareOrder(Store $store, AppSettings $settings, string $address): Order {
        $items = $this->getCart($store);
        $subtotal = 0;
        foreach ($items as $item) { $subtotal += $item->getSubtotal(); }

        return new Order([
            'id' => 'TG-' . random_int(10000000, 99999999),
            'store_id' => $store->getStoreId(),
            'status' => OrderStatus::PENDING->value,
            'delivery_address' => $address,
            'delivery_fee' => $settings->getDeliveryFee(),
            'tax_amount' => round($subtotal * $settings->getTaxPercent() / 100, 2), // only the items are taxed
        ], $items);
    }

    // Saves the order and its items, then empties the cart.
    public function placeOrder(Order $order): void {
        // A transaction saves everything or nothing, so there is never an order with missing items.
        $this->pdo->beginTransaction();
        try {
            // driver_id and estimated_arrival stay empty until the order is shipping.
            $stmt = $this->pdo->prepare(
                'INSERT INTO Orders (id, store_id, customer_id, status, delivery_address, delivery_fee, tax_amount, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, NOW())'
            );
            $stmt->execute([
                $order->getOrderId(),
                $order->getStoreId(),
                $this->getUserId(),
                $order->getStatus()->value,
                $order->getDeliveryAddress(),
                $order->getDeliveryFee(),
                $order->getTaxAmount(),
            ]);

            // The price is saved too, so changing it in the store later does not change old orders.
            $stmt = $this->pdo->prepare(
                'INSERT INTO Electronic_Order (electronic_id, order_id, quantity, unit_price) VALUES (?, ?, ?, ?)'
            );
            foreach ($order->getItems() as $item) {
                $stmt->execute([
                    $item->getElectronic()->getElectronicId(),
                    $order->getOrderId(),
                    $item->getQuantity(),
                    $item->getUnitPrice(),
                ]);
            }

            $this->pdo->commit();
        } catch (PDOException $error) {
            $this->pdo->rollBack();
            throw $error;
        }

        $this->clearCart();
    }

    // Returns the orders that are still on their way. The finished ones are in the order history.
    public function viewCurrentOrders(): array {
        return Order::find($this->pdo,
            "Orders.customer_id = ? AND Orders.status IN ('Pending', 'Confirmed', 'Prepared', 'Shipping')",
            [$this->getUserId()]);
    }

    public function viewOrderHistory(): array {
        return Order::find($this->pdo,
            "Orders.customer_id = ? AND Orders.status IN ('Delivered', 'Delayed', 'Cancelled')",
            [$this->getUserId()]);
    }

    // Returns one order, or null if it does not exist or belongs to another customer.
    public function viewOrder(string $orderId): ?Order {
        $orders = Order::find($this->pdo, 'Orders.id = ? AND Orders.customer_id = ?', [$orderId, $this->getUserId()]);
        return $orders[0] ?? null;
    }

    public function cancelOrder(Order $order): bool { return $order->cancel($this->pdo); }

    // Saves the answer to "Did you receive this order?". Returns false if it cannot be answered anymore.
    public function confirmDelivery(Order $order, bool $received): bool {
        $newStatus = $received ? OrderStatus::DELIVERED : OrderStatus::DELAYED;
        if (!$order->needsAnswer() || !$order->updateStatus($this->pdo, $newStatus)) { return false; }

        // The driver may have a free place now, so give it to an order that is waiting.
        Order::releaseDrivers($this->pdo);
        Order::assignWaitingOrders($this->pdo);
        return true;
    }

    // Returns this customer's own review of an item, or null if there is none.
    public function getReview(StoreItem $item): ?Review {
        foreach ($item->getReviews($this->pdo) as $review) {
            if ($review->getCustomerId() === $this->getUserId()) { return $review; }
        }
        return null;
    }

    // Saves a new review, or edits the old one, since there is only one review per customer for each item.
    public function writeReview(StoreItem $item, int $rating, string $comment): void {
        $review = $this->getReview($item);
        if ($review) {
            $review->edit($this->pdo, $rating, $comment);
            return;
        }

        $stmt = $this->pdo->prepare(
            'INSERT INTO Store_Item_Review (customer_id, store_id, electronic_id, rating, comment) VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $this->getUserId(), $item->getStoreId(), $item->getElectronic()->getElectronicId(), $rating, $comment,
        ]);
    }

    // The customer ID is in the condition, so customers can only delete their own reviews.
    public function deleteReview(Review $review): void {
        $stmt = $this->pdo->prepare(
            'DELETE FROM Store_Item_Review WHERE customer_id = ? AND store_id = ? AND electronic_id = ?'
        );
        $stmt->execute([$this->getUserId(), $review->getStoreId(), $review->getElectronicId()]);
    }

    // Returns a list of what is wrong with a phone number and address. An empty list means both are fine.
    public static function checkContact(string $phone, string $address): array {
        $errors = [];
        if (!preg_match('/^07[789][0-9]{7}$/D', $phone)) {
            $errors[] = 'Enter a Jordanian mobile number, such as 079 123 4567.';
        }
        if ($address === '' || mb_strlen($address) > 256) {
            $errors[] = 'Enter your delivery address (up to 256 characters).';
        }
        return $errors;
    }

    // Returns false if another customer already uses this phone number.
    public function updateContact(string $phone, string $address): bool {
        $stmt = $this->pdo->prepare('UPDATE Customer SET phone = ?, address = ? WHERE id = ?');
        try {
            $stmt->execute([$phone, $address, $this->getUserId()]);
        } catch (PDOException $error) {
            // 23000 means a unique column already has this value.
            if ($error->getCode() === '23000') { return false; }
            throw $error;
        }
        return $this->loadById($this->getUserId()); // so the object has the new details too
    }

    public function getDeliveryAddress(): string { return $this->deliveryAddress; }
}
