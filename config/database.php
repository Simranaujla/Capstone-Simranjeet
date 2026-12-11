<?php
require_once __DIR__ . '/security.php';
// Configure error handling
error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');

// Enable MySQLi exception handling
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
  // Use environment variables for deployment
  // Keep MAMP settings as defaults for local development
  $host = getenv("DB_HOST") ?: "localhost";
  $username = getenv("DB_USER") ?: "root";
  $password = getenv("DB_PASSWORD") ?: "root";
  $database = getenv("DB_NAME") ?: "employee_time_tracking";

 


  try {
    $conn = mysqli_connect($host, $username, $password, $database);
    mysqli_set_charset($conn, "utf8mb4");
  } catch (mysqli_sql_exception $e) {
    // Log database error without exposing connection details
       error_log(
          "Database connection failed. Error code: " . $e->getCode()
      );
    http_response_code(503);
    exit("Database temporarily unavailable. Please try again later.");
  }
