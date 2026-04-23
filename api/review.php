<?php
require_once '../db.php';

require_login(); // Security check

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method Not Allowed');
}

$user_id = $_SESSION['user_id'];
$product_id = (int)$_POST['product_id'];
$rating = (int)$_POST['rating'];
$comment = trim($_POST['comment']);

// 1. Verify if user is a buyer
try {
    $stmt = $pdo->prepare("
        SELECT COUNT(*) 
        FROM orders o 
        JOIN order_items oi ON o.id = oi.order_id 
        WHERE o.user_id = ? AND oi.product_id = ? AND o.status = 'delivered'
    ");
    $stmt->execute([$user_id, $product_id]);
    $is_buyer = $stmt->fetchColumn() > 0;

    if (!$is_buyer) {
        $_SESSION['error'] = "Review Failed: Only customers with verified purchases can leave reviews.";
        header("Location: ../shop.php");
        exit;
    }

    // 2. Prevent duplicate reviews
    $stmt = $pdo->prepare("SELECT id FROM reviews WHERE user_id = ? AND product_id = ?");
    $stmt->execute([$user_id, $product_id]);
    if ($stmt->fetch()) {
        $_SESSION['error'] = "Duplicate Review: You have already submitted a review for this product.";
        header("Location: ../shop.php");
        exit;
    }

    // 3. Insert Review
    $stmt = $pdo->prepare("INSERT INTO reviews (user_id, product_id, rating, comment) VALUES (?, ?, ?, ?)");
    if ($stmt->execute([$user_id, $product_id, $rating, $comment])) {
        $_SESSION['msg'] = "Review submitted successfully.";
    } else {
        $_SESSION['error'] = "Database Failure during review submission.";
    }

} catch (PDOException $e) {
    $_SESSION['error'] = "Critical Database Error.";
}

header("Location: ../shop.php");
exit;
