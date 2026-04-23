<?php
require 'db.php';
$email = 'admin@fortress.com';
$pass = 'admin123';
$hash = password_hash($pass, PASSWORD_DEFAULT);
$stmt = $pdo->prepare("UPDATE users SET password_hash = ?, is_verified = 1 WHERE email = ?");
if ($stmt->execute([$hash, $email])) {
    echo "Diagnostic: Reset $email password to '$pass'. Please try logging in with these credentials.";
} else {
    echo "Diagnostic: Failed to update user.";
}
?>
