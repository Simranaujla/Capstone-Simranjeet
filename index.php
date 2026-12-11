<?php
require_once __DIR__ . '/config/security.php';
// Redirect users to the login page
header("Location: pages/login.php");
exit;