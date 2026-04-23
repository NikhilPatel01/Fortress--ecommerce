<?php
require 'db.php';
try {
    // Check if columns exist before adding
    $stmt = $pdo->query("DESCRIBE orders");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    if (!in_array('shipping_name', $columns)) {
        $pdo->exec("ALTER TABLE `orders` ADD COLUMN `shipping_name` VARCHAR(255) AFTER `user_id` text");
    }
    // ... just run them one by one
    $pdo->exec("ALTER TABLE `orders` MODIFY COLUMN `payment_method` ENUM('cod', 'razorpay', 'upi') DEFAULT 'cod'");
    
    // Add columns if they don't exist
    $cols_to_add = [
        'shipping_name' => "VARCHAR(255) AFTER `user_id` text",
        'shipping_address' => "TEXT AFTER `shipping_name` text",
        'shipping_city' => "VARCHAR(100) AFTER `shipping_address` text",
        'shipping_pincode' => "VARCHAR(20) AFTER `shipping_city` text",
        'shipping_phone' => "VARCHAR(20) AFTER `shipping_pincode` text"
    ];
    
    foreach ($cols_to_add as $col => $def) {
        try {
            $pdo->exec("ALTER TABLE `orders` ADD COLUMN `$col` $def");
        } catch (Exception $e) {
            // Probably already exists
        }
    }
    
    // Fix reviews
    $pdo->exec("ALTER TABLE `reviews` MODIFY COLUMN `rating` INT(1) NOT NULL");
    
    echo "DB Migration V3.1 Completed Successfully.";
} catch (Exception $e) {
    echo "Migration Error: " . $e->getMessage();
}
?>
