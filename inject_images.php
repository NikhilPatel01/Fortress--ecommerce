<?php
require 'db.php';
try {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `product_images` (
          `id` int(11) NOT NULL AUTO_INCREMENT,
          `product_id` int(11) NOT NULL,
          `image_url` varchar(255) NOT NULL,
          PRIMARY KEY (`id`),
          FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");
    $pdo->exec("
        INSERT IGNORE INTO `product_images` (`id`, `product_id`, `image_url`) VALUES
        (1, 1, 'https://images.unsplash.com/photo-1598327105666-5b89351cb31b?w=600&q=80'),
        (2, 1, 'https://images.unsplash.com/photo-1511707171634-5f897ff02aa9?w=600&q=80'),
        (3, 2, 'https://images.unsplash.com/photo-1546435770-a3e426bf472b?w=600&q=80'),
        (4, 2, 'https://images.unsplash.com/photo-1505740420928-5e560c06d30e?w=600&q=80'),
        (5, 3, 'https://images.unsplash.com/photo-1551028719-0c1bd4141bd4?w=600&q=80');
    ");
    echo "Success images injected";
} catch(Exception $e) {
    echo "Error: " . $e->getMessage();
}
