<?php

require_once '../config/session_check.php';
require_once '../config/database.php';

//Restrict access to Employer accounts
if(!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 1) {
    header("Location: dashboard.php");
    exit();
}

// Allow only POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit("Method not allowed.");
}

// Validate CSRF token
if (empty($_SESSION['csrf_token']) ||
    !is_string($_POST['csrf_token'] ?? null) ||
    !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {

    http_response_code(403);
    exit("Invalid request.");
}

//Get employee information

$user_id = filter_var(
    $_POST['id'] ?? '',
    FILTER_VALIDATE_INT
);
$status = $_POST['status'] ?? '';


// Validate employee ID and account status
if (!$user_id || $user_id < 1 ||
    !in_array($status, ['Active', 'Inactive'], true)) {

    http_response_code(400);
    exit("Invalid employee information.");
}

try {
    // Update employee account status
    $sql = "UPDATE users
            SET account_status = ?
            WHERE user_id = ?
            AND role_id = 2";

    $stmt = mysqli_prepare($conn, $sql);

    mysqli_stmt_bind_param(
        $stmt,
        "si",
        $status,
        $user_id
    );

    if (mysqli_stmt_execute($stmt)) {

        if (mysqli_stmt_affected_rows($stmt) > 0) {
            $_SESSION['employee_message'] =
                "Employee status updated successfully.";

            $_SESSION['employee_message_type'] = "success";
        }

        else {
            $_SESSION['employee_message'] =
                "No employee status was changed.";

            $_SESSION['employee_message_type'] = "warning";
        }
    }

    else {
        error_log(mysqli_error($conn));

        $_SESSION['employee_message'] =
            "Unable to update employee status.";

        $_SESSION['employee_message_type'] = "danger";
    }

    mysqli_stmt_close($stmt);
}

catch (mysqli_sql_exception $e) {
    error_log($e->getMessage());

    $_SESSION['employee_message'] =
        "Something went wrong. Please try again.";

    $_SESSION['employee_message_type'] = "danger";
}

// Return to employee management page
header("Location: manage_employees.php");
exit();