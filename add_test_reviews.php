<?php
// Adds two customers and their reviews to test with. Run it once in the terminal: php add_test_reviews.php
// Run add_test_items.php before it, because every review belongs to an item.
if (PHP_SAPI !== 'cli') { exit('Run this from the terminal.'); }
require 'db.php';

// ID, name, address, phone, email. They both have the password test1234.
$customers = [
    ['C101', 'Lina Haddad', 'Jabal Amman, Amman', '0795550191', 'lina@techgo.com'],
    ['C102', 'Yazan Matar', 'Khalda, Amman', '0795550192', 'yazan@techgo.com'],
];
// Customer ID, store ID, electronic ID, rating, comment
$reviews = [
    ['C101', 'S001', 'ARD-UNO-R3', 5, 'Exactly as described, great for beginners.'],
    ['C102', 'S001', 'ARD-UNO-R3', 3, 'Good board, but no USB cable in the box.'],
    ['C101', 'S001', 'LED-5R-10', 5, ''],
];

// INSERT IGNORE skips a row if it is already in the table.
$stmt = $pdo->prepare('INSERT IGNORE INTO Customer (id, name, address, phone, email, password_hash) VALUES (?, ?, ?, ?, ?, ?)');
$added = 0;
foreach ($customers as $customer) {
    $stmt->execute([...$customer, password_hash('test1234', PASSWORD_DEFAULT)]);
    $added += $stmt->rowCount();
}
echo "$added customers added\n";

$stmt = $pdo->prepare('INSERT IGNORE INTO Store_Item_Review (customer_id, store_id, electronic_id, rating, comment) VALUES (?, ?, ?, ?, ?)');
$added = 0;
foreach ($reviews as $review) { $stmt->execute($review); $added += $stmt->rowCount(); }
echo "$added reviews added\n";
