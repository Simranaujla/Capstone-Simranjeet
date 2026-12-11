<?php
require_once __DIR__ . '/../config/security.php';
session_start();

require_once '../config/database.php';
require_once '../config/mailer.php';

$message = "";
$message_type = "info";

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Process password recovery request
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $email = trim($_POST['email'] ?? '');

    // Validate CSRF token
    if (!is_string($_POST['csrf_token'] ?? null) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {

        http_response_code(403);
        exit("Invalid request.");
    }

    // Validate email address
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $message = "Please enter a valid email address.";
        $message_type = "danger";

    } elseif (
        isset($_SESSION['last_reset_request']) &&
        time() - $_SESSION['last_reset_request'] < 60
    ) {

        $message = "Please wait one minute before requesting another reset.";
        $message_type = "warning";

    } else {

        $_SESSION['last_reset_request'] = time();

        // Generic response to prevent account enumeration
        $message = "If an active account exists with this email, a password reset link will be sent.";

        try {

            // Find active user
            $sql = "SELECT user_id, email
                    FROM users
                    WHERE email = ?
                    AND account_status = 'Active'";

            $stmt = mysqli_prepare($conn, $sql);

            mysqli_stmt_bind_param($stmt, "s", $email);
            mysqli_stmt_execute($stmt);

            $result = mysqli_stmt_get_result($stmt);
            $user = mysqli_fetch_assoc($result);

            if ($user) {

                // Generate secure password reset token
                $token = bin2hex(random_bytes(32));
                $token_hash = hash('sha256', $token);

                // Remove previous reset tokens
                $delete_sql = "DELETE FROM password_resets
                               WHERE user_id = ?";

                $delete_stmt = mysqli_prepare($conn, $delete_sql);

                mysqli_stmt_bind_param(
                    $delete_stmt,
                    "i",
                    $user['user_id']
                );

                mysqli_stmt_execute($delete_stmt);

                // Store hashed token with 30-minute expiration
                $insert_sql = "INSERT INTO password_resets
                               (user_id, token_hash, expires_at)
                               VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 30 MINUTE))";

                $insert_stmt = mysqli_prepare($conn, $insert_sql);

                mysqli_stmt_bind_param(
                    $insert_stmt,
                    "is",
                    $user['user_id'],
                    $token_hash
                );

                mysqli_stmt_execute($insert_stmt);

                // Generate password reset link
                $base_url = getenv('APP_URL')
                    ?: 'http://localhost:8888/capstone-Simranaujla';

                $reset_link = rtrim($base_url, '/')
                    . '/pages/reset_password.php?token='
                    . urlencode($token);

                // Email content
                $subject = "Password Reset Request";

                $email_message = "Hello,\n\n"
                    . "A password reset was requested for your account.\n\n"
                    . "Reset your password using the following link:\n"
                    . $reset_link . "\n\n"
                    . "This link expires in 30 minutes.\n\n"
                    . "If you did not request a password reset, "
                    . "please ignore this email.\n\n"
                    . "Employee Time Tracking System";

                // Send password recovery email
                if (!sendEmail($user['email'], $subject, $email_message)) {

                    // Remove token if email delivery fails
                    $cleanup_sql = "DELETE FROM password_resets
                                    WHERE token_hash = ?";

                    $cleanup_stmt = mysqli_prepare($conn, $cleanup_sql);

                    mysqli_stmt_bind_param(
                        $cleanup_stmt,
                        "s",
                        $token_hash
                    );

                    mysqli_stmt_execute($cleanup_stmt);

                    error_log("Password recovery email delivery failed.");
                }
            }

        } catch (mysqli_sql_exception $e) {

            error_log("Password recovery error: " . $e->getMessage());
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Forgot Password</title>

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

                <h2 class="mb-3">Forgot Password</h2>

                <p>
                    Enter your registered email address to receive
                    a password reset link.
                </p>

                <?php if (!empty($message)) { ?>

                    <div class="alert alert-<?php echo htmlspecialchars($message_type); ?>" role="alert">

                        <?php echo htmlspecialchars($message); ?>

                    </div>

                <?php } ?>

                <form method="POST">

                    <input type="hidden"
                        name="csrf_token"
                        value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

                    <div class="mb-3">

                        <label for="email" class="form-label">
                            Email Address
                        </label>

                        <input type="email"
                            id="email"
                            name="email"
                            class="form-control"
                            autocomplete="email"
                            required>

                    </div>

                    <button type="submit"
                        class="btn btn-primary w-100">

                        Send Reset Link

                    </button>

                </form>

                <a href="login.php"
                    class="btn btn-outline-secondary w-100 mt-3">

                    Back to Login

                </a>

            </div>

        </div>

    </main>

</body>
</html>