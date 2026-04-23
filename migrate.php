<?php
require_once 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    die("Unauthorized access. Admin only.");
}

echo "Starting Database Migration...<br>";

try {
    // 1. Add Indexes for performance
    $pdo->exec("ALTER TABLE products ADD INDEX IF NOT EXISTS idx_product_name (name)");
    $pdo->exec("ALTER TABLE products ADD INDEX IF NOT EXISTS idx_product_featured (is_featured)");
    $pdo->exec("ALTER TABLE cart ADD INDEX IF NOT EXISTS idx_cart_user (user_id)");
    
    echo "Indexes added successfully.<br>";

    // 2. Ensure UTF8MB4 for everything
    $pdo->exec("ALTER DATABASE fortress CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("ALTER TABLE users CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("ALTER TABLE products CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("ALTER TABLE categories CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("ALTER TABLE cart CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

    echo "Charset optimization completed.<br>";
    echo "<strong>Migration Successful!</strong>";

} catch (PDOException $e) {
    echo "Migration failed: " . $e->getMessage();
}
?>
<br><a href="admin.php">Return to Dashboard</a>
