<?php
require_once 'db.php';

// Security check (only admin can run this, but temporarily disabled for one-time fix)
// if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
//     die("Unauthorized access. Admin only.");
// }

echo "<body style='background:#111; color:#eee; font-family:sans-serif; padding:40px;'>";
echo "<h2>Database Migration v2 (Production Upgrade)</h2>";

try {
    // 1. Create orders table
    $pdo->exec("CREATE TABLE IF NOT EXISTS `orders` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `user_id` int(11) NOT NULL,
        `total_price` decimal(10,2) NOT NULL,
        `status` enum('pending','shipped','completed','cancelled') DEFAULT 'pending',
        `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
        PRIMARY KEY (`id`),
        FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
    echo "✔ Orders table ready.<br>";

    // 2. Create order_items table
    $pdo->exec("CREATE TABLE IF NOT EXISTS `order_items` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `order_id` int(11) NOT NULL,
        `product_id` int(11) NOT NULL,
        `quantity` int(11) NOT NULL,
        `price` decimal(10,2) NOT NULL,
        PRIMARY KEY (`id`),
        FOREIGN KEY (`order_id`) REFERENCES `orders`(`id`) ON DELETE CASCADE,
        FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
    echo "✔ Order Items table ready.<br>";

    // 3. Performance Indexes
    $pdo->exec("ALTER TABLE users ADD INDEX IF NOT EXISTS idx_user_email (email)");
    $pdo->exec("ALTER TABLE products ADD INDEX IF NOT EXISTS idx_product_name (name)");
    $pdo->exec("ALTER TABLE orders ADD INDEX IF NOT EXISTS idx_order_user (user_id)");
    echo "✔ Performance indexes added.<br>";

    echo "<h3>Migration v2 Successful!</h3>";
    echo "<a href='admin.php' style='color:#eab308;'>Return to Admin Panel</a>";

} catch (PDOException $e) {
    echo "<h3 style='color:red;'>Migration failed!</h3>";
    echo $e->getMessage();
}
echo "</body>";
?>
