<?php
// This is not a page to look at. assets/alerts.js asks it every 30 seconds if there is something
// to tell the customer, and it answers with a list in JSON, which JavaScript can read.
require 'includes/start.php';

$user = new Customer($pdo);
requireLogin($user);

Order::updateAll($pdo);

$alerts = [];
foreach ($user->viewCurrentOrders() as $order) {
    $name = 'Order #' . $order->getOrderId() . ' from ' . $order->getStoreName();

    if ($order->needsAnswer()) {
        $alerts[] = [
            'type' => 'question',
            'orderId' => $order->getOrderId(),
            'text' => "$name should arrive today. Did you receive this order?\n\nPress OK to open it and answer.",
        ];
    } elseif ($order->getStatus() === OrderStatus::PREPARED) {
        $alerts[] = ['type' => 'prepared', 'orderId' => $order->getOrderId(), 'text' => "$name is prepared."];
    } elseif ($order->getStatus() === OrderStatus::SHIPPING) {
        // An order usually gets a driver as soon as it is prepared, so both are said in one alert.
        $alerts[] = ['type' => 'prepared', 'orderId' => $order->getOrderId(), 'text' => "$name is prepared and on its way."];
    }
}

header('Content-Type: application/json');
echo json_encode($alerts);
