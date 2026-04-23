<?php
/**
 * Fortress - Database Configuration
 */

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'fortress');

// Site settings
define('SITE_NAME', 'Fortress');
define('SITE_URL', 'http://localhost/fortress'); // Update this to match your local setup

// Advanced Feature Settings
define('OPENAI_API_KEY', 'your_openai_key_here');
define('RAZORPAY_KEY_ID', 'rzp_test_your_id');
define('RAZORPAY_KEY_SECRET', 'rzp_test_your_secret');

// Email Settings
define('SMTP_HOST', 'smtp.gmail.com');

define('SMTP_USER', 'nikpatel252005@gmail.com');
define('SMTP_PASS', 'ybnyafudqitwwahi'); // 16-digit app password
define('SMTP_PORT', 587);
define('SMTP_ENCRYPTION', 'tls');
define('SMTP_DEBUG', true); // Set to true to see exact PHPMailer errors

define('MAIL_FROM', 'nikpatel252005@gmail.com');
define('MAIL_SENDER_NAME', 'Fortress Store');
?>