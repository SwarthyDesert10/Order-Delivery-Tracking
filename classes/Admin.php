<?php
class Admin extends User {
    public function __construct(PDO $pdo) { parent::__construct($pdo, UserRole::ADMIN); }
    protected function getTable(): string { return 'Admin'; }
    public function getHomePage(): string { return 'admin_orders.php'; }

    // Finds orders by their number, customer, store, or status.
    public function searchOrders(string $search): array {
        // % means "any text". addcslashes makes a % or _ that was typed count as a normal character.
        $like = '%' . addcslashes($search, '%_\\') . '%';
        return Order::find($this->pdo,
            'Orders.id LIKE ? OR Customer.name LIKE ? OR Store.name LIKE ? OR Orders.status LIKE ?',
            [$like, $like, $like, $like]);
    }

    // Returns one order, or null if it does not exist.
    public function viewOrder(string $orderId): ?Order {
        return Order::find($this->pdo, 'Orders.id = ?', [$orderId])[0] ?? null;
    }

    // Returns the orders with an estimated delivery date between two dates, and how many of them are at each stage.
    // The dates look like 2026-12-25. An empty date means there is no limit on that side.
    // Orders without an estimated date yet are only in the report if both dates are empty.
    public function generateReport(string $from, string $to): array {
        $orders = Order::find($this->pdo,
            "(? = '' OR Orders.estimated_arrival >= ?) AND (? = '' OR Orders.estimated_arrival <= ?)",
            [$from, $from, $to, $to]);

        $counts = ['pending' => 0, 'delayed' => 0, 'completed' => 0, 'cancelled' => 0];
        foreach ($orders as $order) {
            $group = match ($order->getStatus()) {
                OrderStatus::DELAYED => 'delayed',
                OrderStatus::DELIVERED => 'completed',
                OrderStatus::CANCELLED => 'cancelled',
                default => 'pending', // everything that is not finished: Pending, Confirmed, Prepared, and Shipping
            };
            $counts[$group]++;
        }

        return ['orders' => $orders, 'counts' => $counts];
    }

    // Runs an INSERT, UPDATE, or DELETE. Returns false if the database refuses it with error 23000, which means
    // a unique value is already used, or that other tables still need the row that is being deleted.
    private function run(string $sql, array $values): bool {
        try {
            $this->pdo->prepare($sql)->execute($values);
            return true;
        } catch (PDOException $error) {
            if ($error->getCode() === '23000') { return false; }
            throw $error;
        }
    }

    // Returns a list of what is wrong with the details of a new worker or driver. An empty list means they are fine.
    public static function checkPerson(string $name, string $phone, string $email): array {
        $errors = [];
        if ($name === '' || mb_strlen($name) > 32) { $errors[] = 'Enter a name (up to 32 characters).'; }
        if (!preg_match('/^07[789][0-9]{7}$/D', $phone)) {
            $errors[] = 'Enter a Jordanian mobile number, such as 079 123 4567.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 64) {
            $errors[] = 'Enter a valid email (up to 64 characters).';
        }
        return $errors;
    }

    // ---- Stores ----

    public function searchStores(string $search): array {
        $like = '%' . addcslashes($search, '%_\\') . '%';
        $stmt = $this->pdo->prepare(
            'SELECT * FROM Store WHERE name LIKE ? OR physical_location LIKE ? OR phone LIKE ? ORDER BY name'
        );
        $stmt->execute([$like, $like, $like]);

        $stores = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) { $stores[] = new Store($row); }
        return $stores;
    }

    // Unlike openStore() in Customer, this also returns stores that are deactivated.
    public function getStore(string $storeId): ?Store {
        $stmt = $this->pdo->prepare('SELECT * FROM Store WHERE id = ?');
        $stmt->execute([$storeId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? new Store($row) : null;
    }

    // Returns false if another store has the same phone number.
    public function addStore(Store $store): bool {
        return $this->run('INSERT INTO Store (id, name, physical_location, phone) VALUES (?, ?, ?, ?)',
            [$store->getStoreId(), $store->getName(), $store->getAddress(), $store->getPhoneNumber()]);
    }

    public function toggleStoreActive(Store $store): void {
        $this->run('UPDATE Store SET is_active = ? WHERE id = ?', [$store->isActive() ? 0 : 1, $store->getStoreId()]);
    }

    // Deletes a store with its workers, items, and reviews.
    // Returns false and deletes nothing if the store has orders, since they are needed for the history and reports.
    public function deleteStore(Store $store): bool {
        $id = [$store->getStoreId()];
        $this->pdo->beginTransaction();
        $this->run('DELETE FROM Store_Item_Review WHERE store_id = ?', $id);
        $this->run('DELETE FROM Store_Item WHERE store_id = ?', $id);
        $this->run('DELETE FROM Store_Worker WHERE store_id = ?', $id);
        $deleted = $this->run('DELETE FROM Store WHERE id = ?', $id);

        // rollBack() brings back everything that was deleted since beginTransaction().
        if ($deleted) { $this->pdo->commit(); } else { $this->pdo->rollBack(); }
        return $deleted;
    }

    // ---- Store workers ----

    public function searchWorkers(string $search): array {
        $like = '%' . addcslashes($search, '%_\\') . '%';
        $stmt = $this->pdo->prepare(
            'SELECT Store_Worker.id FROM Store_Worker
             JOIN Store ON Store.id = Store_Worker.store_id
             WHERE Store_Worker.name LIKE ? OR Store_Worker.phone LIKE ? OR Store_Worker.email LIKE ? OR Store.name LIKE ?
             ORDER BY Store_Worker.name'
        );
        $stmt->execute([$like, $like, $like, $like]);

        $workers = [];
        foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $id) { $workers[] = $this->getWorker($id); }
        return $workers;
    }

    public function getWorker(string $workerId): ?StoreWorker {
        $worker = new StoreWorker($this->pdo);
        return $worker->loadById($workerId) ? $worker : null;
    }

    // Returns false if another worker has the same email or phone number.
    public function addWorker(Store $store, string $name, string $phone, string $email, string $password): bool {
        return $this->run(
            'INSERT INTO Store_Worker (id, store_id, name, phone, email, password_hash) VALUES (?, ?, ?, ?, ?, ?)',
            [uniqid('W'), $store->getStoreId(), $name, $phone, $email, password_hash($password, PASSWORD_DEFAULT)]
        );
    }

    public function deleteWorker(StoreWorker $worker): void {
        $this->run('DELETE FROM Store_Worker WHERE id = ?', [$worker->getUserId()]);
    }

    // Works for store workers and customers, since both are users.
    public function toggleUserActive(User $user): void { $user->setActive(!$user->isActive()); }

    // ---- Delivery drivers ----

    public function searchDrivers(string $search): array {
        $like = '%' . addcslashes($search, '%_\\') . '%';
        $stmt = $this->pdo->prepare(
            'SELECT * FROM Delivery_Driver WHERE name LIKE ? OR phone LIKE ? OR email LIKE ? ORDER BY name'
        );
        $stmt->execute([$like, $like, $like]);

        $drivers = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) { $drivers[] = new DeliveryDriver($row); }
        return $drivers;
    }

    public function getDriver(string $driverId): ?DeliveryDriver {
        $stmt = $this->pdo->prepare('SELECT * FROM Delivery_Driver WHERE id = ?');
        $stmt->execute([$driverId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? new DeliveryDriver($row) : null;
    }

    // Returns false if another driver has the same email or phone number.
    public function addDriver(DeliveryDriver $driver): bool {
        return $this->run('INSERT INTO Delivery_Driver (id, name, phone, email) VALUES (?, ?, ?, ?)',
            [$driver->getDriverId(), $driver->getName(), $driver->getPhoneNumber(), $driver->getEmail()]);
    }

    // A deactivated driver keeps their current orders, but gets no new ones.
    public function toggleDriverActive(DeliveryDriver $driver): void {
        $this->run('UPDATE Delivery_Driver SET is_active = ? WHERE id = ?',
            [$driver->isActive() ? 0 : 1, $driver->getDriverId()]);
    }

    // Returns false if the driver has orders, since old orders still show who delivered them.
    public function deleteDriver(DeliveryDriver $driver): bool {
        return $this->run('DELETE FROM Delivery_Driver WHERE id = ?', [$driver->getDriverId()]);
    }

    // ---- Customers ----

    public function searchCustomers(string $search): array {
        $like = '%' . addcslashes($search, '%_\\') . '%';
        $stmt = $this->pdo->prepare(
            'SELECT id FROM Customer WHERE name LIKE ? OR phone LIKE ? OR email LIKE ? ORDER BY name'
        );
        $stmt->execute([$like, $like, $like]);

        $customers = [];
        foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $id) { $customers[] = $this->getCustomer($id); }
        return $customers;
    }

    public function getCustomer(string $customerId): ?Customer {
        $customer = new Customer($this->pdo);
        return $customer->loadById($customerId) ? $customer : null;
    }

    // Returns how many orders each customer placed, such as ['C001' => 12, 'C002' => 3].
    // Customers without any orders are not in it.
    public function countCustomerOrders(): array {
        return $this->pdo->query('SELECT customer_id, COUNT(*) FROM Orders GROUP BY customer_id')
            ->fetchAll(PDO::FETCH_KEY_PAIR);
    }

    // ---- Reviews and settings ----

    public function viewReviews(string $search): array {
        $like = '%' . addcslashes($search, '%_\\') . '%';
        return Review::find($this->pdo,
            'Customer.name LIKE ? OR Store.name LIKE ? OR Electronic.name LIKE ? OR Store_Item_Review.comment LIKE ?',
            [$like, $like, $like, $like]);
    }

    public function updateSettings(AppSettings $settings): void { $settings->save($this->pdo); }
}
