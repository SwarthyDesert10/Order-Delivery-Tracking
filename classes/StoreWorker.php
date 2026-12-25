<?php
class StoreWorker extends User {
    private Store $store;

    public function __construct(PDO $pdo) { parent::__construct($pdo, UserRole::STORE_WORKER); }
    protected function getTable(): string { return 'Store_Worker'; }
    public function getHomePage(): string { return 'worker_orders.php'; }
    protected function fill(array $row): void {
        parent::fill($row);
        $stmt = $this->pdo->prepare('SELECT * FROM Store WHERE id = ?');
        $stmt->execute([$row['store_id']]);
        $this->store = new Store($stmt->fetch(PDO::FETCH_ASSOC));
    }

    public function getStore(): Store { return $this->store; }

    // Returns the orders of this worker's store that have one of these statuses.
    public function viewOrders(array $statuses): array {
        // One ? for each status, so 2 statuses become "?, ?"
        $marks = implode(', ', array_fill(0, count($statuses), '?'));
        $values = [$this->store->getStoreId()];
        foreach ($statuses as $status) { $values[] = $status->value; }

        return Order::find($this->pdo, "Orders.store_id = ? AND Orders.status IN ($marks)", $values);
    }

    // Returns one order, or null if it does not exist or belongs to another store.
    public function viewOrder(string $orderId): ?Order {
        $orders = Order::find($this->pdo, 'Orders.id = ? AND Orders.store_id = ?', [$orderId, $this->store->getStoreId()]);
        return $orders[0] ?? null;
    }

    // These three return false if the order is not at the right stage for it, for example
    // if the customer cancelled it while the worker was looking at it.
    public function confirmOrder(Order $order): bool {
        return $order->getStatus() === OrderStatus::PENDING && $order->updateStatus($this->pdo, OrderStatus::CONFIRMED);
    }

    public function rejectOrder(Order $order): bool { return $order->cancel($this->pdo); }

    public function markPrepared(Order $order): bool {
        return $order->getStatus() === OrderStatus::CONFIRMED && $order->updateStatus($this->pdo, OrderStatus::PREPARED);
    }
}
