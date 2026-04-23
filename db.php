<?php
/**
 * Fortress - Database Core Class (PDO)
 * 
 * Reusable database class for centralized connection management.
 */

require_once 'config.php';

class Database {
    private static $instance = null;
    private $pdo;

    private function __construct() {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];
            $this->pdo = new PDO($dsn, DB_USER, DB_PASS, $options);

            // Auto-Heal: Ensure production tables exist
            $this->ensureTablesExist();
        } catch (PDOException $e) {
            die("Database connection failed: " . $e->getMessage());
        }
    }

    private function ensureTablesExist() {
        try {
            // Check if 'orders' table exists
            $stmt = $this->pdo->query("SHOW TABLES LIKE 'orders'");
            if ($stmt->rowCount() == 0) {
                // Table doesn't exist, run migration logic
                $this->pdo->exec("CREATE TABLE IF NOT EXISTS `orders` (
                    `id` int(11) NOT NULL AUTO_INCREMENT,
                    `user_id` int(11) NOT NULL,
                    `total_price` decimal(10,2) NOT NULL,
                    `status` enum('pending','shipped','completed','cancelled') DEFAULT 'pending',
                    `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
                    PRIMARY KEY (`id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

                $this->pdo->exec("CREATE TABLE IF NOT EXISTS `order_items` (
                    `id` int(11) NOT NULL AUTO_INCREMENT,
                    `order_id` int(11) NOT NULL,
                    `product_id` int(11) NOT NULL,
                    `quantity` int(11) NOT NULL,
                    `price` decimal(10,2) NOT NULL,
                    PRIMARY KEY (`id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

                $this->pdo->exec("CREATE TABLE IF NOT EXISTS `product_images` (
                    `id` int(11) NOT NULL AUTO_INCREMENT,
                    `product_id` int(11) NOT NULL,
                    `image_url` varchar(500) NOT NULL,
                    PRIMARY KEY (`id`),
                    KEY `idx_product_img` (`product_id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

                // Add Indexes
                $this->pdo->exec("ALTER TABLE users ADD INDEX IF NOT EXISTS idx_user_email (email)");
                $this->pdo->exec("ALTER TABLE products ADD INDEX IF NOT EXISTS idx_product_name (name)");
                $this->pdo->exec("ALTER TABLE orders ADD INDEX IF NOT EXISTS idx_order_user (user_id)");
            }
            
            // Auto-heal missing order columns directly inside try block silently
            $stmt = $this->pdo->query("SHOW COLUMNS FROM orders LIKE 'payment_method'");
            if ($stmt->rowCount() == 0) {
                $this->pdo->exec("ALTER TABLE orders 
                    ADD COLUMN payment_method VARCHAR(50) NOT NULL DEFAULT 'cod',
                    ADD COLUMN payment_status ENUM('pending', 'paid') DEFAULT 'pending',
                    ADD COLUMN shipping_name VARCHAR(100) NOT NULL,
                    ADD COLUMN shipping_phone VARCHAR(20) NOT NULL,
                    ADD COLUMN shipping_address TEXT NOT NULL,
                    ADD COLUMN shipping_city VARCHAR(100) NOT NULL,
                    ADD COLUMN shipping_pincode VARCHAR(20) NOT NULL
                ");
            }
            
        } catch (PDOException $e) {
            // Silently fail or log
        }
    }

    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function getConnection() {
        return $this->pdo;
    }
}

// Instantiate globally for backwards compatibility during migration
$db = Database::getInstance();
$pdo = $db->getConnection();
$db_connected = true;

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Include legacy mysqli for old scripts (optional, for safety during transition)
// $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

require_once 'functions.php';
require_once 'mail.php';
require_once 'includes/OrderManager.php';

// Instantiate OrderManager
$orderManager = new OrderManager($pdo);
?>