<?php

require_once '../config/session_check.php';
require_once '../config/database.php';

//Restrict access to Employer accounts
if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 1){
    header("Location:dashboard.php");
    exit();
}

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = "";
$full_name = "";
$email = "";
$phone = "";

//Process employee creation form
if($_SERVER["REQUEST_METHOD"] == "POST"){
    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $confirm_password = trim($_POST['confirm_password'] ?? '');




    // Validate CSRF token
    if (!is_string($_POST['csrf_token'] ?? null) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {

        $message = "Invalid request. Please try again.";
    }

    //Validate required employee fields
    elseif(empty($full_name) || empty($email) || empty($phone) || empty($password) || empty ($confirm_password)){
        $message = "All fields are required.";
    }

    //Validate employee name
    elseif(!preg_match("/^[a-zA-Z ]+$/", $full_name)){
        $message = "Name can only contain letters and spaces.";
    }

    //Validate email format
    elseif(!filter_var($email,FILTER_VALIDATE_EMAIL)){
        $message = "Please enter a valid email address.";
    }


    //Validate phone number
    elseif(!preg_match("/^[0-9]{10}$/",$phone)){
        $message = "Please enter a valid 10 digit phone number.";
    }

    // Validate password strength
    
    elseif (!preg_match("/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[\W]).{8,}$/", $password)) {

        $message = "Password must contain at least 8 characters, uppercase, lowercase, number, and special character.";

    }

    else{
     try{
        // Check if email already exists
        $check_sql = "SELECT user_id
        FROM users
        WHERE email = ?";

        $check_stmt = mysqli_prepare($conn,$check_sql);

        mysqli_stmt_bind_param(
            $check_stmt,
            "s",
            $email
        );

        mysqli_stmt_execute($check_stmt);

        $check_result = mysqli_stmt_get_result($check_stmt);
        if(mysqli_num_rows($check_result) >0 ){
            $message = "Email already exists.";
        }

        //Check password confirmation
        elseif($password !== $confirm_password){
            $message = "Passwords do not match";
        }

        else{
            //Encrypt employee password
            $hashed_password = password_hash($password,PASSWORD_DEFAULT);

            //Create employee account
            $insert_sql = "INSERT INTO users
            (full_name,email,phone,password_hash,role_id,account_status)
            VALUES (?,?,?,?,2,'Active')";

            $insert_stmt = mysqli_prepare($conn,$insert_sql);

            mysqli_stmt_bind_param(
                $insert_stmt,
                "ssss",
                $full_name,
                $email,
                $phone,
                $hashed_password
            );

            if (mysqli_stmt_execute($insert_stmt)){
                   $_SESSION['employee_message'] =
                        "Employee created successfully.";

                    $_SESSION['employee_message_type'] = "success";

                    mysqli_stmt_close($insert_stmt);
                    mysqli_stmt_close($check_stmt);

                    header("Location: manage_employees.php");
                    exit();
            }
            else{
                    error_log(mysqli_error($conn));
                    $message = "Unable to create employee. Please try again.";
                }

                mysqli_stmt_close($insert_stmt);
            }

            mysqli_stmt_close($check_stmt);
        }

        catch (mysqli_sql_exception $e) {
            error_log($e->getMessage());
            $message = "Unable to create employee. Please try again.";
        }
    }
}
?>


<!DOCTYPE html>
<html>
    <head>
        <title>Create Employee</title>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">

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
        <h1 class="h3 mb-3">Create Employee</h1>


        <p class="text-muted">
                    Create a new employee account and provide login credentials.
                </p>

             <?php if (!empty($message)) { ?>
                   <div class="alert alert-danger" role="alert">
                        <?php echo htmlspecialchars($message); ?>
                    </div>
            <?php } ?>

<form method="POST">

    <input type="hidden"
        name="csrf_token"
        value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

    <div class="mb-3">

        <label for="full_name" class="form-label">
            Full Name
        </label>

        <input type="text"
            class="form-control"
            id="full_name"
            name="full_name"
            value="<?php echo htmlspecialchars($full_name); ?>"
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
            value="<?php echo htmlspecialchars($email); ?>"
            required>

    </div>

    <div class="mb-3">

        <label for="phone" class="form-label">
            Phone Number
        </label>

        <input type="tel"
            class="form-control"
            id="phone"
            name="phone"
            value="<?php echo htmlspecialchars($phone); ?>"
            required>

        <div class="form-text">
            Enter a valid 10 digit phone number.
        </div>

    </div>

    <div class="mb-3">

        <label for="password" class="form-label">
            Password
        </label>

        <input type="password"
            class="form-control"
            id="password"
            name="password"
            autocomplete="new-password"
            aria-describedby="passwordHelp"
            required>

        <div id="passwordHelp" class="form-text">
            Use at least 8 characters, including uppercase,
            lowercase, a number and a special character.
        </div>

    </div>

    <div class="mb-3">

        <label for="confirm_password" class="form-label">
            Confirm Password
        </label>

        <input type="password"
            class="form-control"
            id="confirm_password"
            name="confirm_password"
            autocomplete="new-password"
            required>

    </div>

    <div class="alert alert-light border">

        <strong>Account Role:</strong> Employee

        <br>

        <strong>Account Status:</strong> Active

    </div>

    <button type="submit" class="btn btn-primary w-100">
        Create Employee
    </button>

</form>

<div class="mt-3 text-center">

    <a href="manage_employees.php">
        Back to Manage Employees
    </a>

</div>

            </div>
        </div>

    </main>

</body>
</html>