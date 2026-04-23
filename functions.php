<?php
/**
 * Fortress - Security & Utility Functions
 */

/**
 * Generate CSRF Token
 */
function generate_csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify CSRF Token
 */
function verify_csrf_token($token) {
    if (isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token)) {
        return true;
    }
    return false;
}

/**
 * Sanitize Output to prevent XSS
 */
function xss_clean($data) {
    if (empty($data)) return '';
    return htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
}

/**
 * Require Login to access a page
 */
function require_login() {
    if (!isset($_SESSION['user_id'])) {
        header("Location: login.php");
        exit;
    }
}

/**
 * Require Admin role to access a page
 */
function require_admin() {
    if (session_status() === PHP_SESSION_NONE) session_start();
    require_login();
    if ($_SESSION['role'] !== 'admin') {
        header("Location: index.php");
        exit;
    }
}

/**
 * Format Currency (INR)
 */
function format_price($price) {
    return '₹' . number_format($price, 2);
}

/**
 * Image Upload Helper
 */
function upload_image($file, $target_dir = "uploads/") {
    if (!is_dir($target_dir)) {
        mkdir($target_dir, 0777, true);
    }
    
    $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    $filename = $file['name'];
    $file_ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    
    if (in_array($file_ext, $allowed)) {
        $new_filename = uniqid('img_', true) . '.' . $file_ext;
        $destination = $target_dir . $new_filename;
        
        if (move_uploaded_file($file['tmp_name'], $destination)) {
            return $destination;
        }
    }
    return false;
}

/**
 * Get Status CSS Classes
 */
function get_status_class($status) {
    switch ($status) {
        case 'pending': return 'text-yellow-400 bg-yellow-500/10 border-yellow-500/20';
        case 'shipped': return 'text-blue-400 bg-blue-500/10 border-blue-500/20';
        case 'completed': return 'text-green-400 bg-green-500/10 border-green-500/20';
        case 'cancelled': return 'text-red-400 bg-red-500/10 border-red-500/20';
        default: return 'text-gray-400 bg-gray-500/10 border-gray-500/20';
    }
}

/**
 * Get Product Image with Fallback and formatting
 */
function get_image_path($image) {
    if (empty($image)) {
        return "uploads/default.png";
    }

    if (strpos($image, 'http://') === 0 || strpos($image, 'https://') === 0) {
        return $image;
    }

    if (strpos($image, 'uploads/') === 0) {
        return $image;
    }

    return "uploads/" . $image;
}
?>
