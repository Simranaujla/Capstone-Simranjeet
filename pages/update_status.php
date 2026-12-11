<?php
require_once __DIR__ . '/../config/security.php';
session_start();
require_once '../config/session_check.php';
require_once '../config/database.php';

//Restrict access to Employer only
if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 1) {
    header("Location: dashboard.php");
    exit();
}

// Allow only POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: manage_records.php");
    exit();
}


// Validate CSRF token
$csrf_token = $_POST['csrf_token'] ?? '';

if (
    !isset($_SESSION['csrf_token']) ||
    !is_string($csrf_token) ||
    !hash_equals($_SESSION['csrf_token'], $csrf_token)
) {
    $_SESSION['record_message'] = "Invalid request. Please try again.";
    $_SESSION['record_message_type'] = "danger";

    header("Location: manage_records.php");
    exit();
}

// Get and validate record ID
$record_id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if ($record_id === false || $record_id === null || $record_id <= 0) {
    $_SESSION['record_message'] = "Invalid time record.";
    $_SESSION['record_message_type'] = "danger";
    header("Location: manage_records.php");
    exit();
}


// Get approval status
$status = $_POST['status'] ?? '';

// Validate approval status
if (!in_array($status, ["Approved", "Rejected"], true)) {
    $_SESSION['record_message'] = "Invalid approval status.";
    $_SESSION['record_message_type'] = "danger";

    header("Location: manage_records.php");
    exit();
}

//Update approval status
try{
$sql = "UPDATE time_records
        SET approval_status = ?
        WHERE record_id = ?
        AND punch_in IS NOT NULL
        AND punch_out IS NOT NULL
        AND total_hours IS NOT NULL";
$stmt = mysqli_prepare($conn, $sql);

mysqli_stmt_bind_param(
    $stmt,
    "si",
    $status,
    $record_id
);


mysqli_stmt_execute($stmt);

// Provide feedback after updating the record
    if (mysqli_stmt_affected_rows($stmt) > 0) {

        $_SESSION['record_message'] =
            "Time record " . strtolower($status) . " successfully.";

        $_SESSION['record_message_type'] = "success";

    } else {

        $_SESSION['record_message'] =
            "No changes made. The record may be incomplete, unavailable or already " .
            strtolower($status) . ".";

        $_SESSION['record_message_type'] = "warning";
    }

    mysqli_stmt_close($stmt);

} catch (mysqli_sql_exception $e) {

    // Log database error on the server
    error_log("Time record status update failed. Error code: " . $e->getCode());

    // Display a user-friendly error message
    $_SESSION['record_message'] =
        "Unable to update the time record. Please try again later.";

    $_SESSION['record_message_type'] = "danger";
}


//Redirect back to management page
header("Location: manage_records.php");

exit();

?>

