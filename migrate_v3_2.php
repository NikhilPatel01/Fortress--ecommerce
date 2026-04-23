<?php
require 'db.php';
try {
    // Modify existing enum
    $pdo->exec("ALTER TABLE `orders` MODIFY COLUMN `payment_method` ENUM('cod', 'razorpay', 'upi') DEFAULT 'cod'");
    
    // Add columns one by one, ignore if already exists
    $cols = [
        "ALTER TABLE `orders` ADD COLUMN `shipping_name` VARCHAR(255) AFTER `user_id` ",
        "ALTER TABLE `orders` ADD COLUMN `shipping_address` TEXT AFTER `shipping_name` ",
        "ALTER TABLE `orders` ADD COLUMN `shipping_city` VARCHAR(100) AFTER `shipping_address` ",
        "ALTER TABLE `orders` ADD COLUMN `shipping_pincode` VARCHAR(20) AFTER `shipping_city` ",
        "ALTER TABLE `orders` ADD COLUMN `shipping_phone` VARCHAR(20) AFTER `shipping_pincode` "
    ];
    
    foreach ($cols as $sql) {
        try {
            $pdo->exec($sql);
        } catch (Exception $e) {
            // Probably already exists
        }
    }
    
    // Fix reviews typo
    $pdo->exec("ALTER TABLE `reviews` MODIFY COLUMN `rating` INT(1) NOT NULL");
    
    echo "DB Migration V3.2 Completed Successfully.";
} catch (Exception $e) {
    echo "Migration Error: " . $e->getMessage();
}
?>
