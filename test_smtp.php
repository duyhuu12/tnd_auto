<?php
require_once 'config/smtp_config.php';
require_once 'vendor/phpmailer/phpmailer/src/Exception.php';
require_once 'vendor/phpmailer/phpmailer/src/PHPMailer.php';
require_once 'vendor/phpmailer/phpmailer/src/SMTP.php';

use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;

$smtp = smtp_config();
$mail = new PHPMailer(true);

try {
    // Server settings
    $mail->SMTPDebug = SMTP::DEBUG_SERVER;              // Enable verbose debug output
    $mail->isSMTP();                                    // Send using SMTP
    $mail->Host       = $smtp['host'];                  // Set the SMTP server to send through
    $mail->SMTPAuth   = true;                           // Enable SMTP authentication
    $mail->Username   = $smtp['username'];              // SMTP username
    $mail->Password   = $smtp['password'];              // SMTP password
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS; // Enable TLS encryption; `PHPMailer::ENCRYPTION_SMTPS` encouraged
    $mail->Port       = $smtp['port'];                  // TCP port to connect to, use 465 for `PHPMailer::ENCRYPTION_SMTPS` above
    $mail->CharSet    = 'UTF-8';

    // Recipients
    $mail->setFrom($smtp['from_email'], $smtp['from_name']);
    $mail->addAddress($smtp['from_email'], 'Test Recipient'); // Send to self

    // Content
    $mail->isHTML(true);                                // Set email format to HTML
    $mail->Subject = 'Test SMTP Connection';
    $mail->Body    = 'This is a test email to verify SMTP configuration.';

    $mail->send();
    echo "\nMessage has been sent successfully\n";
} catch (Exception $e) {
    echo "\nMessage could not be sent. Mailer Error: {$mail->ErrorInfo}\n";
}
