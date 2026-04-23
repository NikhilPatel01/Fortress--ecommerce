<?php
$conn = new mysqli('localhost', 'root', '', 'fortress');
if($conn->connect_error) {
    die("Connection failed");
}

// Add profile_pic if it doesn't exist
$result = $conn->query("SHOW COLUMNS FROM users LIKE 'profile_pic'");
if($result->num_rows == 0) {
    $conn->query("ALTER TABLE users ADD COLUMN profile_pic varchar(255) DEFAULT NULL");
    echo "Added profile_pic column. ";
}

// Create cart table if it doesn't exist
$conn->query("CREATE TABLE IF NOT EXISTS `cart` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 1,
  `added_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
echo "Cart table checked. ";

// Add newsletter table
$conn->query("CREATE TABLE IF NOT EXISTS `newsletter` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `email` varchar(255) NOT NULL,
  `subscribed_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
echo "Newsletter table checked. ";

echo "Database fix complete.";
?>
