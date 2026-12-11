<?php
require_once __DIR__ . '/../config/security.php';
session_start();

require_once '../config/database.php';

header("Referrer-Policy: no-referrer");
header("Cache-Control: no-store");

$message = "";
$message_type = "danger";
$valid_token = false;
$success = false;

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Retrieve reset token
$token = $_POST['token'] ?? $_GET['token'] ?? '';

if (is_string($token) &&
    preg_match('/^[a-f0-9]{64}$/D', $token)) {

    $token_hash = hash('sha256', $token);

    try {

        // Check whether reset token is valid
        $sql = "SELECT password_resets.user_id
                FROM password_resets
                INNER JOIN users
                ON password_resets.user_id = users.user_id
                WHERE token_hash = ?
                AND expires_at > NOW()
                AND users.account_status = 'Active'";

        $stmt = mysqli_prepare($conn, $sql);

        mysqli_stmt_bind_param($stmt, "s", $token_hash);
        mysqli_stmt_execute($stmt);

        $result = mysqli_stmt_get_result($stmt);
        $record = mysqli_fetch_assoc($result);

        mysqli_stmt_close($stmt);

        if ($record) {

            $valid_token = true;

        } else {

            $message = "This password reset link is invalid or expired.";
        }

        // Process password reset
        if ($valid_token &&
            $_SERVER["REQUEST_METHOD"] == "POST") {

            // Validate CSRF token
            if (!is_string($_POST['csrf_token'] ?? null) ||
                !hash_equals(
                    $_SESSION['csrf_token'],
                    $_POST['csrf_token']
                )) {

                http_response_code(403);
                exit("Invalid request.");
            }

            $password = $_POST['password'] ?? '';
            $confirm_password = $_POST['confirm_password'] ?? '';

            $password_pattern =
                "/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[\W]).{8,}$/";

            // Validate new password
            if (!is_string($password) ||
                !is_string($confirm_password) ||
                empty($password) ||
                empty($confirm_password)) {

                $message = "All fields are required.";

            } elseif ($password !== $confirm_password) {

                $message = "Passwords do not match.";

            } elseif (
                strlen($password) > 72 ||
                trim($password) !== $password ||
                !preg_match($password_pattern, $password)
            ) {

                $message = "Password must contain 8 to 72 bytes, "
                    . "uppercase, lowercase, number and special character, "
                    . "without leading or trailing spaces.";

            } else {

                $user_id = $record['user_id'];

                $hashed_password = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                // Start database transaction
                mysqli_begin_transaction($conn);

                try {

                    // Lock user record during password reset
                    $lock_sql = "SELECT user_id FROM users
                                 WHERE user_id = ?
                                 AND account_status = 'Active'
                                 FOR UPDATE";

                    $lock_stmt = mysqli_prepare($conn, $lock_sql);

                    mysqli_stmt_bind_param(
                        $lock_stmt,
                        "i",
                        $user_id
                    );

                    mysqli_stmt_execute($lock_stmt);

                    $lock_result = mysqli_stmt_get_result($lock_stmt);
                    $active_user = mysqli_fetch_assoc($lock_result);

                    mysqli_stmt_close($lock_stmt);

                    if (!$active_user) {
                        throw new RuntimeException(
                            "Account is unavailable."
                        );
                    }

                    // Consume reset token
                    $delete_sql = "DELETE FROM password_resets
                                   WHERE token_hash = ?
                                   AND user_id = ?
                                   AND expires_at > NOW()";

                    $delete_stmt = mysqli_prepare(
                        $conn,
                        $delete_sql
                    );

                    mysqli_stmt_bind_param(
                        $delete_stmt,
                        "si",
                        $token_hash,
                        $user_id
                    );

                    mysqli_stmt_execute($delete_stmt);

                    if (mysqli_stmt_affected_rows($delete_stmt) !== 1) {

                        throw new RuntimeException(
                            "Reset token is no longer valid."
                        );
                    }

                    // Update password and reset account lockout
                    $update_sql = "UPDATE users
                                   SET password_hash = ?,
                                       failed_login_attempts = 0,
                                       locked_until = NULL
                                   WHERE user_id = ?";

                    $update_stmt = mysqli_prepare(
                        $conn,
                        $update_sql
                    );

                    mysqli_stmt_bind_param(
                        $update_stmt,
                        "si",
                        $hashed_password,
                        $user_id
                    );

                    mysqli_stmt_execute($update_stmt);

                    // Remove any remaining reset tokens
                    $cleanup_sql = "DELETE FROM password_resets
                                    WHERE user_id = ?";

                    $cleanup_stmt = mysqli_prepare(
                        $conn,
                        $cleanup_sql
                    );

                    mysqli_stmt_bind_param(
                        $cleanup_stmt,
                        "i",
                        $user_id
                    );

                    mysqli_stmt_execute($cleanup_stmt);

                    mysqli_commit($conn);

                    // Clear current session
                    session_unset();
                    session_destroy();

                    $success = true;
                    $valid_token = false;

                    $message = "Password reset successful. "
                        . "You can now log in with your new password.";

                    $message_type = "success";

                } catch (Exception $e) {

                    mysqli_rollback($conn);

                    error_log(
                        "Password reset failed: " . $e->getMessage()
                    );

                    $message = "Unable to reset password. "
                        . "Please request a new reset link.";

                    $valid_token = false;
                }
            }
        }

    } catch (mysqli_sql_exception $e) {

        error_log("Password reset error: " . $e->getMessage());

        $message = "Unable to process your request. Please try again.";

        $valid_token = false;
    }

} else {

    $message = "Invalid password reset link.";
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Reset Password</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <link rel="stylesheet" href="../assets/css/style.css">

</head>

<body>

    <main class="container py-5">

        <h1 class="text-center mb-4">
            Employee Time Tracking System
        </h1>

        <div class="card form-card shadow-sm">

            <div class="card-body p-4">

                <h2 class="mb-3">Reset Password</h2>

                <?php if (!empty($message)) { ?>

                    <div class="alert alert-<?php echo htmlspecialchars($message_type); ?>" role="alert">

                        <?php echo htmlspecialchars($message); ?>

                    </div>

                <?php } ?>

                <?php if ($valid_token && !$success) { ?>

                    <form method="POST" action="reset_password.php">

                        <input type="hidden"
                            name="csrf_token"
                            value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

                        <input type="hidden"
                            name="token"
                            value="<?php echo htmlspecialchars($token); ?>">

                        <div class="mb-3">

                            <label for="password" class="form-label">
                                New Password
                            </label>

                            <input type="password"
                                id="password"
                                name="password"
                                class="form-control"
                                autocomplete="new-password"
                                required>

                            <small class="text-muted">
                                Minimum 8 characters, including uppercase,
                                lowercase, number and special character.
                            </small>

                        </div>

                        <div class="mb-3">

                            <label for="confirm_password" class="form-label">
                                Confirm New Password
                            </label>

                            <input type="password"
                                id="confirm_password"
                                name="confirm_password"
                                class="form-control"
                                autocomplete="new-password"
                                required>

                        </div>

                        <button type="submit"
                            class="btn btn-primary w-100">

                            Reset Password

                        </button>

                    </form>

                <?php } elseif (!$success) { ?>

                    <a href="forgot_password.php"
                        class="btn btn-primary w-100">

                        Request New Reset Link

                    </a>

                <?php } ?>

                <a href="login.php"
                    class="btn btn-outline-secondary w-100 mt-3">

                    Back to Login

                </a>

            </div>

        </div>

    </main>

</body>
</html>