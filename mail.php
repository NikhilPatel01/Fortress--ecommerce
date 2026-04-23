<?php
/**
 * Fortress - Email System Configuration (PHPMailer)
 * This file handles the SMTP setup for reliable email delivery via Gmail.
 */

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

if (file_exists(__DIR__ . '/vendor/autoload.php')) {
    require_once __DIR__ . '/vendor/autoload.php';
}

require_once 'config.php';

class Mailer
{

    public static function sendMail($to, $subject, $body)
    {
        $mail = new PHPMailer(true);
        $debug = true; // Toggle for debugging

        try {
            // SMTP CONFIGURATION
            $mail->isSMTP();
            $mail->Host = 'smtp.gmail.com';
            $mail->SMTPAuth = true;

            // Gmail Credentials - Should be set in config.php but defaulting here if needed.
            // Using constants from config if they exist
            $mail->Username = SMTP_USER;
            $mail->Password = SMTP_PASS;

            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port = 587;

            // DEBUGGING
            if ($debug) {
                $mail->SMTPDebug = 2; // 2 = client and server messages
                // Optional: divert debug output to a log file instead of screen if requested
                $mail->Debugoutput = function ($str, $level) {
                    $logFile = __DIR__ . '/logs/mail.log';
                    if (!is_dir(dirname($logFile))) {
                        mkdir(dirname($logFile), 0777, true);
                    }
                    file_put_contents($logFile, date('Y-m-d H:i:s') . " [$level] $str\n", FILE_APPEND);
                };
            } else {
                $mail->SMTPDebug = 0;
            }

            // SENDER INFO
            $fromEmail = SMTP_USER;
            $fromName = 'Fortress';
            $mail->setFrom($fromEmail, $fromName);

            // EMAIL CONTENT
            $mail->addAddress($to);
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body = $body;
            $mail->AltBody = strip_tags($body);

            $mail->send();
            return true;
        } catch (Exception $e) {
            // Log Error
            $logFile = __DIR__ . '/logs/mail.log';
            if (!is_dir(dirname($logFile))) {
                mkdir(dirname($logFile), 0777, true);
            }
            file_put_contents($logFile, date('Y-m-d H:i:s') . " [ERROR] Mailer Error: {$mail->ErrorInfo}\n", FILE_APPEND);
            return false;
        }
    }

    public static function sendVerification($email, $name, $token)
    {
        $subject = "Verify Your Fortress Account";
        $verifyLink = "http://localhost/fortress/verify.php?token=" . $token;

        // Example HTML Template requested by user
        $message = '<html>
        <body style="font-family: sans-serif; background: #0a0a0a; color: #ffffff; padding: 20px;">
        <div style="max-width: 600px; margin: auto; background: #1a1a1a; padding: 40px; border-radius: 20px; border: 1px solid #333;">
            <h1 style="color: #facc15;">Welcome, ' . htmlspecialchars($name) . '</h1>
            <p>Verify your email address to complete your registration at Fortress.</p>
            <a href="' . $verifyLink . '" style="display: inline-block; padding: 15px 30px; background: #facc15; color: #000; text-decoration: none; border-radius: 10px; font-weight: bold; margin-top: 20px;">Verify Email</a>
            <p style="margin-top: 30px; color: #666; font-size: 12px;">If you did not request this, you can safely ignore this email.</p>
        </div>
        </body>
        </html>';

        return self::sendMail($email, $subject, $message);
    }

    public static function sendPasswordReset($email, $token)
    {
        $resetUrl = "http://" . $_SERVER['HTTP_HOST'] . "/fortress/reset-password.php?token=" . $token;
        $subject = "Reset Your Fortress Password";
        $message = "
            <html>
            <body style='font-family: sans-serif; background: #0a0a0a; color: #ffffff; padding: 20px;'>
                <div style='max-width: 600px; margin: auto; background: #1a1a1a; padding: 40px; border-radius: 20px; border: 1px solid #333;'>
                    <h1 style='color: #facc15;'>Password Reset Request</h1>
                    <p>Click the button below to reset your password. This link expires in 1 hour.</p>
                    <a href='$resetUrl' style='display: inline-block; background: #facc15; color: #000; padding: 15px 30px; border-radius: 10px; text-decoration: none; font-weight: bold; margin-top: 20px;'>Reset Password</a>
                </div>
            </body>
            </html>";
        return self::sendMail($email, $subject, $message);
    }
}
?>