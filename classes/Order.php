<?php
class Order {
    private string $orderId;
    private string $storeId;
    private OrderStatus $status;
    private string $deliveryAddress;
    private float $deliveryFee;
    private float $taxAmount;
    private array $items;
    private string $storeName;
    private string $customerName;
    private string $customerPhone;
    private ?DateTime $createdAt;
    private ?DateTime $estimatedArrival;
    private bool $due;  // true from the estimated delivery date onwards
    private bool $late; // true from the day after it
    private string $driverName;
    private string $driverPhone;

    // $row has the same names as the columns of the Orders table, and $items is a list of OrderItem objects.
    public function __construct(array $row, array $items) {
        $this->orderId = $row['id'];
        $this->storeId = $row['store_id'];
        $this->status = OrderStatus::from($row['status']);
        $this->deliveryAddress = $row['delivery_address'];
        $this->deliveryFee = (float) $row['delivery_fee'];
        $this->taxAmount = (float) $row['tax_amount'];
        $this->items = $items;

        // An order that is not saved yet does not have these.
        $this->storeName = $row['store_name'] ?? '';
        $this->customerName = $row['customer_name'] ?? '';
        $this->customerPhone = $row['customer_phone'] ?? '';
        $this->due = (bool) ($row['is_due'] ?? false);
        $this->late = (bool) ($row['is_late'] ?? false);
        $this->driverName = $row['driver_name'] ?? '';
        $this->driverPhone = $row['driver_phone'] ?? '';
        $this->createdAt = isset($row['created_at']) ? new DateTime($row['created_at']) : null;
        $this->estimatedArrival = isset($row['estimated_arrival']) ? new DateTime($row['estimated_arrival']) : null;
    }

    // Loads saved orders with their items, newest first. $where is the condition, and $values fills in its ?
    // For example: Order::find($pdo, 'Orders.customer_id = ?', ['C001'])
    // $where is always written by us and never by the user, so it is safe to put inside the query.
    // LEFT JOIN also keeps the orders that have no driver yet, which a normal JOIN would leave out.
    public static function find(PDO $pdo, string $where, array $values): array {
        $stmt = $pdo->prepare(
            "SELECT Orders.*, Store.name AS store_name,
                    Customer.name AS customer_name, Customer.phone AS customer_phone,
                    Orders.estimated_arrival <= CURDATE() AS is_due, Orders.estimated_arrival < CURDATE() AS is_late,
                    Delivery_Driver.name AS driver_name, Delivery_Driver.phone AS driver_phone
             FROM Orders
             JOIN Store ON Store.id = Orders.store_id
             JOIN Customer ON Customer.id = Orders.customer_id
             LEFT JOIN Delivery_Driver ON Delivery_Driver.id = Orders.driver_id
             WHERE $where
             ORDER BY Orders.created_at DESC"
        );
        $stmt->execute($values);

        $orders = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $orders[] = new Order($row, self::findItems($pdo, $row['id']));
        }
        return $orders;
    }

    // Loads the items of one order as OrderItem objects.
    private static function findItems(PDO $pdo, string $orderId): array {
        $stmt = $pdo->prepare(
            'SELECT Electronic.id, Electronic.name, Electronic.specifications, Electronic_Order.quantity, Electronic_Order.unit_price
             FROM Electronic_Order
             JOIN Electronic ON Electronic.id = Electronic_Order.electronic_id
             WHERE Electronic_Order.order_id = ?
             ORDER BY Electronic.name'
        );
        $stmt->execute([$orderId]);

        $items = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $electronic = new Electronic($row['id'], $row['name'], $row['specifications'] ?? '');
            $items[] = new OrderItem($electronic, $row['quantity'], (float) $row['unit_price']);
        }
        return $items;
    }

    // Moves the order to a new status. Returns false if someone else changed the order first.
    public function updateStatus(PDO $pdo, OrderStatus $newStatus): bool {
        // The old status is checked inside the UPDATE, in case the customer cancels
        // at the same moment that the store confirms.
        $stmt = $pdo->prepare('UPDATE Orders SET status = ? WHERE id = ? AND status = ?');
        $stmt->execute([$newStatus->value, $this->orderId, $this->status->value]);

        // rowCount() is how many rows were changed, so 0 means the status was already different.
        if ($stmt->rowCount() === 0) { return false; }

        $this->status = $newStatus;
        return true;
    }

    // Returns false if the order is not Pending anymore.
    public function cancel(PDO $pdo): bool {
        return $this->status === OrderStatus::PENDING && $this->updateStatus($pdo, OrderStatus::CANCELLED);
    }

    // Gives a prepared order to the active driver with the fewest orders, and sets it to Shipping.
    // Returns false if every driver is full, and the order stays Prepared.
    public function assignDriver(PDO $pdo, AppSettings $settings): bool {
        // A transaction does all of the changes or none of them.
        $pdo->beginTransaction();
        try {
            // FOR UPDATE makes other orders wait here until this one is done,
            // so two orders can never take the last free place of the same driver.
            $row = $pdo->query(
                'SELECT * FROM Delivery_Driver WHERE is_active = 1 ORDER BY active_jobs, id LIMIT 1 FOR UPDATE'
            )->fetch(PDO::FETCH_ASSOC);
            $driver = $row ? new DeliveryDriver($row) : null;

            if (!$driver || !$driver->hasFreeSlot($settings->getMaxDriverOrders())
                || !$this->updateStatus($pdo, OrderStatus::SHIPPING)) {
                $pdo->rollBack();
                return false;
            }

            $stmt = $pdo->prepare('UPDATE Orders SET driver_id = ? WHERE id = ?');
            $stmt->execute([$driver->getDriverId(), $this->orderId]);
            $stmt = $pdo->prepare('UPDATE Delivery_Driver SET active_jobs = active_jobs + 1 WHERE id = ?');
            $stmt->execute([$driver->getDriverId()]);
            $this->estimateArrival($pdo, $settings);

            $pdo->commit();
            return true;
        } catch (PDOException $error) {
            $pdo->rollBack();
            throw $error;
        }
    }

    // Sets the estimated delivery date to today plus the delivery days from the app settings.
    private function estimateArrival(PDO $pdo, AppSettings $settings): void {
        $stmt = $pdo->prepare('UPDATE Orders SET estimated_arrival = CURDATE() + INTERVAL ? DAY WHERE id = ?');
        $stmt->execute([$settings->getDeliveryDays(), $this->orderId]);
    }

    // On the delivery date, the customer is asked if they received the order.
    public function needsAnswer(): bool {
        return $this->status === OrderStatus::SHIPPING && $this->due && !$this->late;
    }

    // Sets the order to Delayed if its delivery date passed and the customer did not answer.
    public function checkDelayed(PDO $pdo): bool {
        return $this->status === OrderStatus::SHIPPING && $this->late && $this->updateStatus($pdo, OrderStatus::DELAYED);
    }

    // Counts the orders of every driver again, so finished orders stop taking up their places.
    // Delivered orders do not count, and Delayed ones stop counting 2 days after their delivery date.
    public static function releaseDrivers(PDO $pdo): void {
        $pdo->exec(
            "UPDATE Delivery_Driver SET active_jobs = (
                 SELECT COUNT(*) FROM Orders
                 WHERE Orders.driver_id = Delivery_Driver.id
                 AND (Orders.status = 'Shipping'
                      OR (Orders.status = 'Delayed' AND Orders.estimated_arrival + INTERVAL 2 DAY > CURDATE()))
             )"
        );
    }

    // Does everything that depends on the date. There is no program running in the background,
    // so the pages that show orders call this first.
    public static function updateAll(PDO $pdo): void {
        foreach (self::find($pdo, 'Orders.status = ?', [OrderStatus::SHIPPING->value]) as $order) {
            $order->checkDelayed($pdo);
        }
        self::releaseDrivers($pdo);
        self::assignWaitingOrders($pdo);
    }

    // Tries to give a driver to every order that is still Prepared, starting with the oldest one.
    public static function assignWaitingOrders(PDO $pdo): void {
        $settings = new AppSettings($pdo);
        foreach (array_reverse(self::find($pdo, 'Orders.status = ?', [OrderStatus::PREPARED->value])) as $order) {
            if (!$order->assignDriver($pdo, $settings)) { return; }
        }
    }

    public function getOrderId(): string { return $this->orderId; }
    public function getStoreId(): string { return $this->storeId; }
    public function getStatus(): OrderStatus { return $this->status; }
    public function getDeliveryAddress(): string { return $this->deliveryAddress; }
    public function getDeliveryFee(): float { return $this->deliveryFee; }
    public function getTaxAmount(): float { return $this->taxAmount; }
    public function getItems(): array { return $this->items; }
    public function getStoreName(): string { return $this->storeName; }
    public function getCustomerName(): string { return $this->customerName; }
    public function getCustomerPhone(): string { return $this->customerPhone; }
    public function getDriverName(): string { return $this->driverName; }
    public function getDriverPhone(): string { return $this->driverPhone; }
    public function getCreatedAt(): ?DateTime { return $this->createdAt; }
    public function getEstimatedArrival(): ?DateTime { return $this->estimatedArrival; }

    // How many pieces are in the order, so 2 Arduinos and 1 LED pack are 3 items.
    public function countItems(): int {
        $count = 0;
        foreach ($this->items as $item) { $count += $item->getQuantity(); }
        return $count;
    }

    // The price of all the items together, before the tax and the delivery fee.
    public function getSubtotal(): float {
        $subtotal = 0;
        foreach ($this->items as $item) { $subtotal += $item->getSubtotal(); }
        return round($subtotal, 2);
    }

    public function calculateTotal(): float {
        return round($this->getSubtotal() + $this->taxAmount + $this->deliveryFee, 2);
    }
}
