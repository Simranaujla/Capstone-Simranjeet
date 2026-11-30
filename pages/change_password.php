<?php

require_once '../config/session_check.php';
require_once '../config/database.php';

//Verify user login session
if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit();
}

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = "";
$message_type = "danger";

//Process password change request
if($_SERVER["REQUEST_METHOD"] == "POST"){

    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    //Validate CSRF token
    if(!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        $message = "Invalid request. Please try again.";
    }

    //Validate required fields
    elseif(empty($current_password) || empty($new_password) || empty($confirm_password)){
        $message = "All password fields are required.";
    }


    //Check new password and confirmation
    elseif($new_password !== $confirm_password){
        $message = "New password and confirmation password do not match.";
    }


    //Check if new password is differrent 
    elseif ($current_password === $new_password){
        $message = "New password must be different from your current password.";
    }
    //Validate password strength
    elseif (!preg_match("/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[\W]).{8,}$/", $new_password)){
        $message = "Password must contain at least 8 characters, uppercase,lowercase,number, and special character.";
    }

    else{
        try{
            //Fetch current password 
            $sql = "SELECT password_hash
                    FROM users
                    WHERE user_id = ? ";

            $stmt = mysqli_prepare($conn,$sql);

            mysqli_stmt_bind_param(
                $stmt,
                "i",
                $_SESSION['user_id']
            );

            mysqli_stmt_execute($stmt);

            $result = mysqli_stmt_get_result($stmt);

            $user = mysqli_fetch_assoc($result);

            //Verify current password
            if (!$user || !password_verify($current_password, $user['password_hash'])) {
                $message = "Current password is incorrect.";
            }

            else{
                //Hash new password
                $hashed_password = password_hash(
                    $new_password,
                    PASSWORD_DEFAULT
                );

                //Update password
                $update_sql = "UPDATE users
                SET password_hash = ?
                WHERE user_id = ? ";

                $update_stmt = mysqli_prepare(
                    $conn,
                    $update_sql
                );

                mysqli_stmt_bind_param(
                    $update_stmt,
                    "si",
                    $hashed_password,
                    $_SESSION['user_id']
                );

                if(mysqli_stmt_execute($update_stmt)){
                    session_regenerate_id(true);
                    $message = "Password updated successfully.";
                    $message_type = "success";
                }
                else{
                    error_log(mysqli_error($conn));
                    $message = "Unable to update password. Please try again.";
                }

                mysqli_stmt_close($update_stmt);
            }
            mysqli_stmt_close($stmt);
        }
        catch (mysqli_sql_exception $e) {
            // Log database error without showing it to the user
            error_log($e->getMessage());
            $message = "Something went wrong. Please try again.";  
        }    
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Change Password</title>

    <!-- Bootstrap CSS -->
     <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

     <!-- Custom CSS -->
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <nav class="navbar navbar-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="dashboard.php">
                Employee Time Tracking System
            </a>

            <a class="btn btn-outline-light" href="logout.php">
                Logout
            </a>
        </div>
    </nav>

    <main class="container py-4">

        <div class="card shadow-sm form-card">
            <div class="card-body p-4">

                <h1 class="h3 mb-3">Change Password</h1>

                <p class="text-muted">
                    Update your password to keep your account secure.
                </p>



    <?php if(!empty($message)) { ?>
        <div class="alert alert-<?php echo $message_type; ?>" role="alert">
        <?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?>
        </div>
    
    <?php } ?>

                <form method="POST">

                    <input type="hidden" name="csrf_token"
                        value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">

                    <div class="mb-3">
                        <label for="current_password" class="form-label">
                            Current Password
                        </label>

                        <input type="password"
                            class="form-control"
                            id="current_password"
                            name="current_password"
                            autocomplete="current-password"
                            required>
                    </div>

                    <div class="mb-3">
                        <label for="new_password" class="form-label">
                            New Password
                        </label>

                        <input type="password"
                            class="form-control"
                            id="new_password"
                            name="new_password"
                            autocomplete="new-password"
                            aria-describedby="passwordHelp"
                            required>

                        <div id="passwordHelp" class="form-text">
                            Use at least 8 characters, including uppercase,
                            lowercase, a number and a special character.
                        </div>
                    </div>

                    <div class="mb-4">
                        <label for="confirm_password" class="form-label">
                            Confirm New Password
                        </label>

                        <input type="password"
                            class="form-control"
                            id="confirm_password"
                            name="confirm_password"
                            autocomplete="new-password"
                            required>
                    </div>

                    <button type="submit" class="btn btn-primary w-100">
                        Update Password
                    </button>

                </form>

                <div class="mt-3 text-center">
                    <a href="profile.php">Back to Profile</a>
                </div>

            </div>
        </div>

    </main>

</body>
</html>