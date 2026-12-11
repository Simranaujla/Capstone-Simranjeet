<?php 
require_once __DIR__ . '/security.php';
//Start session 
if (session_status() === PHP_SESSION_NONE){
    session_start();
}

// Database connection
require_once __DIR__ . '/database.php';

//Session timeout: 20 minutes
$session_timeout = 1200;

//Check if user is logged in 
if(!isset($_SESSION['user_id'])){
    header("Location: ../pages/login.php");
    exit();
}

//Check insctive time
if (isset($_SESSION['last_activity'])){
    $inactive_time = time() - $_SESSION['last_activity'];

    if($inactive_time >= $session_timeout){
        //Destroy expired session
        session_unset();
        session_destroy();

        header("Location: ../pages/login.php?timeout=1");
        exit();
    }
}


// Verify current account status
$user_id = $_SESSION['user_id'];


try {

    $sql = "SELECT account_status, role_id
            FROM users
            WHERE user_id = ?";

    $stmt = mysqli_prepare($conn, $sql);

    mysqli_stmt_bind_param($stmt, "i", $user_id);

    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $user = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);

    // End session if account is inactive or no longer exists
    if (!$user || $user['account_status'] !== 'Active') {

        session_unset();
        session_destroy();

        header("Location: ../pages/login.php?inactive=1");
        exit();
    }

    // Keep session role updated
    $_SESSION['role_id'] = $user['role_id'];

} catch (mysqli_sql_exception $e) {

    error_log("Session verification failed. Error code: " . $e->getCode());

    http_response_code(503);
    exit("Unable to verify your session. Please try again.");
}


//Update last activity time
$_SESSION['last_activity'] = time();


