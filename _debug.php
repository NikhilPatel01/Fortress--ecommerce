<?php
require 'db.php';
$stmt = $pdo->query('SELECT email, password_hash FROM users');
while($r = $stmt->fetch()) {
    echo $r['email'] . ' : ' . $r['password_hash'] . "\n";
}
