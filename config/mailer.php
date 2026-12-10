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
    // Use Brevo API when configured
    if (getenv('BREVO_API_KEY')) {
          return sendBrevoEmail($recipient, $subject, $message);
     }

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

// Send email using Brevo API
function sendBrevoEmail($recipient, $subject, $message) {

    try {

        $apiKey = getenv('BREVO_API_KEY');
        $senderEmail = getenv('BREVO_SENDER_EMAIL');
        $senderName = getenv('BREVO_SENDER_NAME')
            ?: 'Employee Time Tracking System';

        if (!$apiKey || !$senderEmail) {
            throw new RuntimeException("Email configuration is missing.");
        }

        // Prepare email data
        $data = [
            'sender' => [
                'name' => $senderName,
                'email' => $senderEmail
            ],
            'to' => [
                ['email' => $recipient]
            ],
            'subject' => $subject,
            'textContent' => $message
        ];

        // Send HTTPS request to Brevo
        $ch = curl_init('https://api.brevo.com/v3/smtp/email');

        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_HTTPHEADER => [
                'accept: application/json',
                'api-key: ' . $apiKey,
                'content-type: application/json'
            ],
            CURLOPT_POSTFIELDS => json_encode(
                $data,
                JSON_THROW_ON_ERROR
            )
        ]);

        $response = curl_exec($ch);
        $statusCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

        if ($response === false || $statusCode !== 201) {
            error_log("Brevo email failed. HTTP status: " . $statusCode);
            return false;
        }

        return true;

    } catch (Throwable $e) {

        error_log("Brevo email delivery failed.");

        return false;
    }
}