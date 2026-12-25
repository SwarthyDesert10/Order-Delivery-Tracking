<?php
// The stages of an order. The values are the same as the ones the Orders table accepts.
enum OrderStatus: string {
    case PENDING = 'Pending';
    case CONFIRMED = 'Confirmed';
    case PREPARED = 'Prepared';
    case SHIPPING = 'Shipping';
    case DELIVERED = 'Delivered';
    case DELAYED = 'Delayed';
    case CANCELLED = 'Cancelled';

    // Finished orders cannot change anymore, and are shown in the order history.
    public function isFinished(): bool {
        return in_array($this, [self::DELIVERED, self::DELAYED, self::CANCELLED], true);
    }
}
