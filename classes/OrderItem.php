<?php
// One line of an order (or of the cart): an electronic, how many of it, and the price of one.
class OrderItem {
    private Electronic $electronic;
    private int $quantity;
    private float $unitPrice;

    public function __construct(Electronic $electronic, int $quantity, float $unitPrice) {
        $this->electronic = $electronic;
        $this->quantity = $quantity;
        $this->unitPrice = $unitPrice;
    }

    public function getElectronic(): Electronic { return $this->electronic; }
    public function getQuantity(): int { return $this->quantity; }
    public function getUnitPrice(): float { return $this->unitPrice; }
    public function getSubtotal(): float { return round($this->unitPrice * $this->quantity, 2); }
}
