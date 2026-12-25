<?php
// Drivers do not log in, so this class does not extend User.
class DeliveryDriver {
    private string $driverId;
    private string $name;
    private string $phoneNumber;
    private string $email;
    private bool $active;
    private int $activeOrders;

    // $row is one row from the Delivery_Driver table.
    public function __construct(array $row) {
        $this->driverId = $row['id'];
        $this->name = $row['name'];
        $this->phoneNumber = $row['phone'];
        $this->email = $row['email'];
        $this->active = (bool) $row['is_active'];
        $this->activeOrders = $row['active_jobs'];
    }

    public function getDriverId(): string { return $this->driverId; }
    public function getName(): string { return $this->name; }
    public function getPhoneNumber(): string { return $this->phoneNumber; }
    public function getEmail(): string { return $this->email; }
    public function isActive(): bool { return $this->active; }
    public function getActiveOrders(): int { return $this->activeOrders; }

    public function hasFreeSlot(int $maxOrders): bool { return $this->activeOrders < $maxOrders; }
}
