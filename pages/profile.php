<?php
    
    require_once '../config/session_check.php';
    require_once '../config/database.php';

    //Verify user login session
    if (!isset ($_SESSION['user_id'])){
        header("Location:login.php");
        exit();
    }

    // Generate CSRF token
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    $message ="";
    $message_type = "danger";

    //Process profile update request
    if ($_SERVER["REQUEST_METHOD"] == "POST"){
       $full_name = trim($_POST['full_name'] ?? '');
       $phone = trim($_POST['phone'] ?? '');
       $email = trim($_POST['email'] ?? '');

       // Validate CSRF token
        if (!is_string($_POST['csrf_token'] ?? null) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
            $message = "Invalid request. Please try again.";
        }


        // Validate required profile fields
        if(empty($full_name) || empty($email) || empty($phone) ){
            $message = "Name ,email and phone number are required.";
        }

        //Validate full name 
        elseif(!preg_match("/^[a-zA-Z ]+$/", $full_name)){
            $message = "Name can only contain letter and spaces";
        }

        //Validate phone number format
        elseif (!preg_match("/^[0-9]{10}$/",$phone)){
            $message = "Please enter a valid 10 digit phone number.";
        }
        
        //Validate email format
        elseif(!filter_var($email,FILTER_VALIDATE_EMAIL)){
            $message = "Please enter a valid email address.";
        }

        else{
            try{
                //Check if email already exists
                $check_sql = "SELECT user_id
                FROM users
                WHERE email= ?
                AND user_id != ?";
            
                $check_stmt =mysqli_prepare($conn,$check_sql);

                mysqli_stmt_bind_param(
                    $check_stmt,
                    "si",
                    $email,
                    $_SESSION['user_id']
                );

                mysqli_stmt_execute($check_stmt);

        
                $check_result = mysqli_stmt_get_result($check_stmt);

                if(mysqli_num_rows($check_result)>0){
                    $message = "Email is already in use.";
                }

                else{
                    //Update employee profile information
                    $update_sql = "UPDATE users 
                    SET full_name = ? ,
                    email = ?,
                    phone =? 
                    WHERE user_id = ?";


                    $update_stmt =
                    mysqli_prepare($conn, $update_sql);

                    mysqli_stmt_bind_param(
                        $update_stmt,
                        "sssi",
                        $full_name,
                        $email,
                        $phone,
                        $_SESSION['user_id']
                    );

                    if (mysqli_stmt_execute($update_stmt)){

                        // Update name in the current session
                         $_SESSION['full_name'] = $full_name;

                         $message = "Profile updated successfully";
                         $message_type = "success";
                    } else{
                        error_log(mysqli_error($conn));
                        $message = "Unable to update profile. Please try again.";
                    }
                    mysqli_stmt_close($update_stmt);
                }
                 mysqli_stmt_close($check_stmt);

            }
            catch (mysqli_sql_exception $e) {
                error_log($e->getMessage());
                $message = "Something went wrong. Please try again.";
        }
    }
}


// Fetch user profile information
$user = null;

try {
    $sql = "SELECT full_name, email, phone
            FROM users
            WHERE user_id = ?";

    $stmt = mysqli_prepare($conn, $sql);

    mysqli_stmt_bind_param(
        $stmt,
        "i",
        $_SESSION['user_id']
    );

    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $user = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);

    if (!$user) {
        $message = "Unable to find your profile.";
        $message_type = "danger";
    }
}

catch (mysqli_sql_exception $e) {
    error_log($e->getMessage());
    $message = "Unable to load your profile. Please try again.";
    $message_type = "danger";
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Profile</title>

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Custom CSS -->
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/profile.css">
</head>

<body class="profile-page">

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

                <h1 class="h3 mb-3">My Profile</h1>

                <p class="text-muted">
                    View and update your personal information.
                </p>

                <?php if (!empty($message)) { ?>
                    <div class="alert alert-<?php echo $message_type; ?>" role="alert">
                        <?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?>
                    </div>
                <?php } ?>

                <?php if ($user) { ?>

                    <form method="POST">

                        <input type="hidden" name="csrf_token"
                            value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">

                        <div class="mb-3">

                            <label for="full_name" class="form-label">
                                Full Name
                            </label>

                            <input type="text"
                                class="form-control"
                                id="full_name"
                                name="full_name"
                                autocomplete="name"
                                value="<?php echo htmlspecialchars($user['full_name'], ENT_QUOTES, 'UTF-8'); ?>"
                                required>

                        </div>

                        <div class="mb-3">

                            <label for="email" class="form-label">
                                Email Address
                            </label>

                            <input type="email"
                                class="form-control"
                                id="email"
                                name="email"
                                autocomplete="email"
                                value="<?php echo htmlspecialchars($user['email'], ENT_QUOTES, 'UTF-8'); ?>"
                                required>

                        </div>

                        <div class="mb-4">

                            <label for="phone" class="form-label">
                                Phone Number
                            </label>

                            <input type="tel"
                                class="form-control"
                                id="phone"
                                name="phone"
                                autocomplete="tel"
                                value="<?php echo htmlspecialchars($user['phone'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                                required>

                            <div class="form-text">
                                Enter a valid 10 digit phone number.
                            </div>

                        </div>

                        <button type="submit" class="btn btn-primary w-100">
                            Update Profile
                        </button>

                    </form>

                    <hr class="my-4">

                    <h2 class="h5">Account Security</h2>

                    <p class="text-muted">
                        Manage your account password.
                    </p>

                    <a href="change_password.php"
                        class="btn btn-outline-primary w-100">
                        Change Password
                    </a>

                <?php } ?>

                <div class="mt-3 text-center">

                    <a href="dashboard.php">
                        Back to Dashboard
                    </a>

                </div>

            </div>
        </div>

    </main>

</body>
</html>