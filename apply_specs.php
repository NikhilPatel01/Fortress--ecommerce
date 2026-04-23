<?php
require 'db.php';
try {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `product_specifications` (
          `id` int(11) NOT NULL AUTO_INCREMENT,
          `product_id` int(11) NOT NULL,
          `spec_name` varchar(100) NOT NULL,
          `spec_value` varchar(255) NOT NULL,
          PRIMARY KEY (`id`),
          FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");
    $pdo->exec("
        INSERT IGNORE INTO `product_specifications` (`id`, `product_id`, `spec_name`, `spec_value`) VALUES
        (1, 1, 'Display', '6.7\" OLED, 120Hz'),
        (2, 1, 'Processor', 'Snapdragon 9 Gen 3'),
        (3, 1, 'Battery', '5000 mAh, 100W Fast Charge'),
        (4, 2, 'Battery Life', 'Up to 40 Hours'),
        (5, 2, 'Connectivity', 'Bluetooth 5.3'),
        (6, 3, 'Material', 'Water-resistant GORE-TEX'),
        (7, 8, 'Material', 'Breathable Mesh & Aluminum Frame'),
        (8, 8, 'Adjustability', '3D Armrests, Lumbar Support');
    ");
    echo "Success";
} catch(Exception $e) {
    echo "Error: " . $e->getMessage();
}
