<?php

require_once __DIR__ . '/config/database.php';

header('Content-Type: application/json');
header('Cache-Control: no-store');

try {

    // Check database availability
    mysqli_query($conn, "SELECT 1");

    http_response_code(200);

    echo json_encode([
        "status" => "healthy"
    ]);

} catch (mysqli_sql_exception $e) {

    // Log the error securely
    error_log("Health check failed. Error code: " . $e->getCode());

    http_response_code(503);

    echo json_encode([
        "status" => "unavailable"
    ]);
}