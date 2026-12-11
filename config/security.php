<?php

// Security headers
header("X-Frame-Options: DENY");
header("X-Content-Type-Options: nosniff");
header("Referrer-Policy: no-referrer");

// Configure session security before starting a session
if (session_status() === PHP_SESSION_NONE) {

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_samesite', 'Lax');

    // Use secure cookies in the HTTPS production environment
    $app_url = getenv('APP_URL') ?: '';

    if (parse_url($app_url, PHP_URL_SCHEME) === 'https' ||
        (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')) {

        ini_set('session.cookie_secure', '1');
    }
}