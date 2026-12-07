<?php

use PHPMailer\PHPMailer\PHPMailer;

require_once __DIR__ . '/../vendor/autoload.php';

// Load local email configuration if available
$local_config = [];

if (file_exists(__DIR__ . '/mail_local.php')) {
    $local_config = require __DIR__ . '/mail_local.php';
}

// Send email using SMTP
function sendEmail($recipient, $subject, $message) {

    global $local_config;

    try {

        $username = getenv('SMTP_USERNAME')
            ?: ($local_config['username'] ?? '');

        $password = getenv('SMTP_PASSWORD')
            ?: ($local_config['password'] ?? '');

        if (empty($username) || empty($password)) {
            throw new RuntimeException("Email configuration is missing.");
        }

        $mail = new PHPMailer(true);

        // SMTP configuration
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = $username;
        $mail->Password = $password;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;
        $mail->Timeout = 15;
        $mail->CharSet = 'UTF-8';

        // Sender and recipient
        $mail->setFrom(
            $username,
            'Employee Time Tracking System'
        );

        $mail->addAddress($recipient);

        // Email content
        $mail->isHTML(false);
        $mail->Subject = $subject;
        $mail->Body = $message;

        $mail->send();

        return true;

    } catch (Exception $e) {

        error_log("Email delivery failed: " . $e->getMessage());

        return false;
    }
}