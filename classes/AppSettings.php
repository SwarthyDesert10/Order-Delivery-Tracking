<?php
class AppSettings {
    private float $deliveryFee;
    private float $taxPercent;
    private int $deliveryDays;
    private int $maxDriverOrders;

    // The App_Settings table only has one row, so there is nothing to search for.
    public function __construct(PDO $pdo) {
        $row = $pdo->query('SELECT * FROM App_Settings')->fetch(PDO::FETCH_ASSOC);
        $this->deliveryFee = (float) $row['delivery_fee'];
        $this->taxPercent = (float) $row['tax_percent'];
        $this->deliveryDays = $row['delivery_days'];
        $this->maxDriverOrders = $row['max_driver_jobs'];
    }

    // Changes the values in this object. They are only stored in the database after save().
    public function change(float $deliveryFee, float $taxPercent, int $deliveryDays, int $maxDriverOrders): void {
        $this->deliveryFee = $deliveryFee;
        $this->taxPercent = $taxPercent;
        $this->deliveryDays = $deliveryDays;
        $this->maxDriverOrders = $maxDriverOrders;
    }

    public function save(PDO $pdo): void {
        $stmt = $pdo->prepare(
            'UPDATE App_Settings SET delivery_fee = ?, tax_percent = ?, delivery_days = ?, max_driver_jobs = ?'
        );
        $stmt->execute([$this->deliveryFee, $this->taxPercent, $this->deliveryDays, $this->maxDriverOrders]);
    }

    public function getDeliveryFee(): float { return $this->deliveryFee; }
    public function getTaxPercent(): float { return $this->taxPercent; }
    public function getDeliveryDays(): int { return $this->deliveryDays; }
    public function getMaxDriverOrders(): int { return $this->maxDriverOrders; }
}
