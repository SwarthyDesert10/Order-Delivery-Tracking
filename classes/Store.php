<?php
class Store {
    private string $storeId;
    private string $name;
    private string $address;
    private string $phoneNumber;
    private bool $active;

    // $row is one row from the Store table.
    public function __construct(array $row) {
        $this->storeId = $row['id'];
        $this->name = $row['name'];
        $this->address = $row['physical_location'];
        $this->phoneNumber = $row['phone'];
        $this->active = (bool) $row['is_active'];
    }

    public function getStoreId(): string { return $this->storeId; }
    public function getName(): string { return $this->name; }
    public function getAddress(): string { return $this->address; }
    public function getPhoneNumber(): string { return $this->phoneNumber; }
    public function isActive(): bool { return $this->active; }

    // There are 6 store icons (store0.png to store5.png).
    // crc32 turns the ID into a number, so the same store always gets the same icon.
    public function getIcon(): string { return 'assets/store' . crc32($this->storeId) % 6 . '.png'; }

    // Returns what this store sells as StoreItem objects. The search checks the name and the part ID.
    public function getItems(PDO $pdo, string $search = ''): array {
        $like = '%' . addcslashes($search, '%_\\') . '%';

        // The price is in Store_Item and the name is in Electronic, so JOIN puts the two together.
        $stmt = $pdo->prepare(
            'SELECT Electronic.id, Electronic.name, Electronic.specifications, Store_Item.price
             FROM Store_Item
             JOIN Electronic ON Electronic.id = Store_Item.electronic_id
             WHERE Store_Item.store_id = ? AND (Electronic.name LIKE ? OR Electronic.id LIKE ?)
             ORDER BY Electronic.name'
        );
        $stmt->execute([$this->storeId, $like, $like]);

        $items = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $electronic = new Electronic($row['id'], $row['name'], $row['specifications'] ?? '');
            $items[] = new StoreItem($this->storeId, (float) $row['price'], $electronic);
        }
        return $items;
    }

    // Returns one item, or null if this store does not sell it.
    public function getItem(PDO $pdo, string $electronicId): ?StoreItem {
        foreach ($this->getItems($pdo) as $item) {
            if ($item->getElectronic()->getElectronicId() === $electronicId) { return $item; }
        }
        return null;
    }
}
