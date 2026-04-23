<?php
/**
 * Fortress - Order Management Logic
 */

class OrderManager {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    /**
     * Validate stock for all items in a cart
     */
    public function validateStock($userId) {
        $stmt = $this->pdo->prepare("
            SELECT c.quantity, p.name, p.stock_quantity 
            FROM cart c 
            JOIN products p ON c.product_id = p.id 
            WHERE c.user_id = ?
        ");
        $stmt->execute([$userId]);
        $items = $stmt->fetchAll();

        foreach ($items as $item) {
            if ($item['quantity'] > $item['stock_quantity']) {
                throw new Exception("Insufficient stock for " . $item['name'] . ". Available: " . $item['stock_quantity']);
            }
        }
        return true;
    }

    /**
     * Deduct stock after order
     */
    public function deductStock($userId) {
        $stmt = $this->pdo->prepare("
            UPDATE products p
            JOIN cart c ON p.id = c.product_id
            SET p.stock_quantity = p.stock_quantity - c.quantity
            WHERE c.user_id = ?
        ");
        return $stmt->execute([$userId]);
    }

    /**
     * Transition order status and update timestamps
     */
    public function updateStatus($orderId, $newStatus) {
        $allowedTransitions = [
            'pending' => ['approved', 'cancelled'],
            'approved' => ['shipped', 'cancelled'],
            'shipped' => ['delivered'],
            'delivered' => [],
            'cancelled' => []
        ];

        // Fetch current status
        $stmt = $this->pdo->prepare("SELECT status FROM orders WHERE id = ?");
        $stmt->execute([$orderId]);
        $order = $stmt->fetch();

        if (!$order) return false;

        $currentStatus = $order['status'];
        if (!in_array($newStatus, $allowedTransitions[$currentStatus])) {
            return false;
        }

        // Prepare update
        $timestampColumn = '';
        switch ($newStatus) {
            case 'approved': $timestampColumn = 'approved_at'; break;
            case 'shipped': $timestampColumn = 'shipped_at'; break;
            case 'delivered': $timestampColumn = 'delivered_at'; break;
            case 'cancelled': $timestampColumn = 'cancelled_at'; break;
        }

        $sql = "UPDATE orders SET status = ?";
        if ($timestampColumn) {
            $sql .= ", $timestampColumn = CURRENT_TIMESTAMP";
        }
        $sql .= " WHERE id = ?";

        return $this->pdo->prepare($sql)->execute([$newStatus, $orderId]);
    }

    /**
     * Cancel an order (only if pending)
     */
    public function cancelOrder($orderId, $userId) {
        $stmt = $this->pdo->prepare("SELECT status FROM orders WHERE id = ? AND user_id = ?");
        $stmt->execute([$orderId, $userId]);
        $order = $stmt->fetch();

        if ($order && $order['status'] === 'pending') {
            return $this->updateStatus($orderId, 'cancelled');
        }
        return false;
    }
}
