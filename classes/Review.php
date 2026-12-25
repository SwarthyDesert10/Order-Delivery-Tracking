<?php
class Review {
    private string $customerId;
    private string $storeId;
    private string $electronicId;
    private string $customerName;
    private string $storeName;
    private string $electronicName;
    private int $rating;
    private string $comment;

    public function __construct(array $row) {
        $this->customerId = $row['customer_id'];
        $this->storeId = $row['store_id'];
        $this->electronicId = $row['electronic_id'];
        $this->customerName = $row['customer_name'];
        $this->storeName = $row['store_name'];
        $this->electronicName = $row['electronic_name'];
        $this->rating = $row['rating'];
        $this->comment = $row['comment'] ?? ''; // the comment is optional
    }

    // Loads reviews, with the names from the other tables. It works like Order::find().
    public static function find(PDO $pdo, string $where, array $values): array {
        $stmt = $pdo->prepare(
            "SELECT Store_Item_Review.*, Customer.name AS customer_name,
                    Store.name AS store_name, Electronic.name AS electronic_name
             FROM Store_Item_Review
             JOIN Customer ON Customer.id = Store_Item_Review.customer_id
             JOIN Store ON Store.id = Store_Item_Review.store_id
             JOIN Electronic ON Electronic.id = Store_Item_Review.electronic_id
             WHERE $where
             ORDER BY Customer.name"
        );
        $stmt->execute($values);

        $reviews = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) { $reviews[] = new Review($row); }
        return $reviews;
    }

    public function edit(PDO $pdo, int $rating, string $comment): void {
        $stmt = $pdo->prepare(
            'UPDATE Store_Item_Review SET rating = ?, comment = ?
             WHERE customer_id = ? AND store_id = ? AND electronic_id = ?'
        );
        $stmt->execute([$rating, $comment, $this->customerId, $this->storeId, $this->electronicId]);
        $this->rating = $rating;
        $this->comment = $comment;
    }

    public function getCustomerId(): string { return $this->customerId; }
    public function getStoreId(): string { return $this->storeId; }
    public function getElectronicId(): string { return $this->electronicId; }
    public function getCustomerName(): string { return $this->customerName; }
    public function getStoreName(): string { return $this->storeName; }
    public function getElectronicName(): string { return $this->electronicName; }
    public function getRating(): int { return $this->rating; }
    public function getComment(): string { return $this->comment; }

    // "Lina Haddad" becomes "Lina H.", so customers do not see each other's full names.
    public function getShortName(): string {
        $names = explode(' ', $this->customerName);
        return count($names) === 1 ? $names[0] : $names[0] . ' ' . mb_substr(end($names), 0, 1) . '.';
    }

    // A rating of 4 becomes ★★★★☆
    public function getStars(): string { return str_repeat('★', $this->rating) . str_repeat('☆', 5 - $this->rating); }
}
