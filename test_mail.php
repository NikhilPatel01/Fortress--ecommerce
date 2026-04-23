<?php
/**
 * Fortress - Email System Test Script (Safe + Detailed)
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'mail.php';

echo "<h1>Fortress Email Deployment Test</h1>";
echo "<pre>";

echo "Checking system...\n";

// Check if class exists
if (!class_exists('Mailer')) {
    die("ERROR: Mailer class not found. Check mail.php");
}

// Check SMTP config
if (!defined('SMTP_USER') || !defined('SMTP_PASS')) {
    die("ERROR: SMTP config missing in config.php");
}

echo "Mailer class loaded ✅\n";
echo "SMTP config found ✅\n\n";

$testRecipient = SMTP_USER;
$subject = "Fortress SMTP Test";
$body = "
    <h2>SMTP Working 🚀</h2>
    <p>Your email system is operational.</p>
";

echo "Sending test email to: $testRecipient...\n\n";

$result = Mailer::sendMail($testRecipient, $subject, $body);

if ($result) {
    echo "SUCCESS: Email sent successfully.\n";
} else {
    echo "FAILED: Email not sent.\n";
    echo "Check logs/mail.log for error details.\n";
}

echo "</pre>";
?>