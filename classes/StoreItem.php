<?php
// An electronic that a store sells, with the price in that store.
class StoreItem {
    private string $storeId;
    private float $price;
    private Electronic $electronic;

    public function __construct(string $storeId, float $price, Electronic $electronic) {
        $this->storeId = $storeId;
        $this->price = $price;
        $this->electronic = $electronic;
    }

    public function getStoreId(): string { return $this->storeId; }
    public function getPrice(): float { return $this->price; }
    public function getElectronic(): Electronic { return $this->electronic; }

    // The reviews of this item in this store. The same item in another store has its own reviews.
    public function getReviews(PDO $pdo): array {
        return Review::find($pdo, 'Store_Item_Review.store_id = ? AND Store_Item_Review.electronic_id = ?',
            [$this->storeId, $this->electronic->getElectronicId()]);
    }
}
