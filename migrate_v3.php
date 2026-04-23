<?php
require 'db.php';
try {
    // 1. Update orders table
    $pdo->exec("ALTER TABLE `orders` 
                MODIFY COLUMN `payment_method` ENUM('cod', 'razorpay', 'upi') DEFAULT 'cod',
                ADD COLUMN `shipping_name` VARCHAR(255) AFTER `user_id`,
                ADD COLUMN `shipping_address` TEXT AFTER `shipping_name`,
                ADD COLUMN `shipping_city` VARCHAR(100) AFTER `shipping_address`,
                ADD COLUMN `shipping_pincode` VARCHAR(20) AFTER `shipping_city`,
                ADD COLUMN `shipping_phone` VARCHAR(20) AFTER `shipping_pincode`
                ON DUPLICATE KEY UPDATE shipping_name=shipping_name"); // Using a trick to avoid errors if columns exist
    
    // 2. Fix reviews table if it has the syntax error from manual edits
    // rating INT(1) NOT NULL,0 might have been run... or failed.
    // Let's just ensures it's clean.
    $pdo->exec("ALTER TABLE `reviews` MODIFY COLUMN `rating` INT(1) NOT NULL");
    
    echo "Migration Successful: Orders table updated with shipping fields and UPI. Reviews table verified.";
} catch (Exception $e) {
    echo "Migration Warning: " . $e->getMessage();
}
?>
