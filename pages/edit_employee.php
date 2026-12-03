<?php

require_once '../config/session_check.php';
require_once '../config/database.php';


//Restrict access to Employer accounts
if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 1){
    header("Location: dashboard.php");
    exit();
}

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = "";

// Validate employee ID
$user_id = filter_var(
    $_GET['id'] ?? '',
    FILTER_VALIDATE_INT
);

if (!$user_id || $user_id < 1) {
    header("Location: manage_employees.php");
    exit();
}

try{
    //Fetch employee profile information
    $sql = "SELECT full_name,email,phone
    FROM users
    WHERE user_id = ? ";

    $stmt = mysqli_prepare($conn,$sql);

    mysqli_stmt_bind_param(
    $stmt,
    "i",
    $user_id
    );

    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);

    $user = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);

    // Check if employee exists
    if (!$user) {
        $_SESSION['employee_message'] = "Employee not found.";
        $_SESSION['employee_message_type'] = "danger";

        header("Location: manage_employees.php");
        exit();
    }

    $full_name = $user['full_name'];
    $email = $user['email'];
    $phone = $user['phone'] ?? '';
    
    
    //Process employee profile update
    if ($_SERVER["REQUEST_METHOD"] == "POST"){
        $full_name = trim($_POST['full_name']);
        $email = trim($_POST['email']);
        $phone = trim($_POST['phone']);

        // Validate CSRF token
        if (!is_string($_POST['csrf_token'] ?? null) ||
            !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {

            $message = "Invalid request. Please try again.";
        }
    //Validate required employee fields
    elseif (empty($full_name) || empty($email) || empty($phone)){
        $message = "All fields are required.";
    }

    //Validate employee name
    elseif (!preg_match ("/^[a-zA-Z ]+$/", $full_name)){
        $message = "Name can only contain letters and spaces.";
    }

    //Validate employee email
    elseif(!filter_var($email, FILTER_VALIDATE_EMAIL)){
        $message = "Please enter a valid email address.";
    }


    //Validate employee phone number
    elseif(!preg_match("/^[0-9]{10}$/", $phone)){
        $message = "Please enter a valid 10 digit phone number.";
    }

    else{
            // Check if email already exists
            $check_sql = "SELECT user_id
                          FROM users
                          WHERE email = ?
                          AND user_id != ?";

            $check_stmt = mysqli_prepare($conn, $check_sql);

            mysqli_stmt_bind_param(
                $check_stmt,
                "si",
                $email,
                $user_id
            );

            mysqli_stmt_execute($check_stmt);

            $check_result = mysqli_stmt_get_result($check_stmt);

            if (mysqli_num_rows($check_result) > 0) {
                $message = "Email already exists.";
            }

            else{
    

        //Update emloyee profile users
       $update_sql = "UPDATE users
       SET full_name = ?,
       email = ?,
       phone = ?
       WHERE user_id = ?
       AND role_id = 2";

        $update_stmt = mysqli_prepare($conn,$update_sql);

        mysqli_stmt_bind_param(
            $update_stmt,
            "sssi",
            $full_name,
            $email,
            $phone,
            $user_id
        );


        if(mysqli_stmt_execute($update_stmt)){
             $_SESSION['employee_message'] = "Employee profile updated successfully." ;
                    $_SESSION['employee_message_type'] = "success";

                    mysqli_stmt_close($update_stmt);
                    mysqli_stmt_close($check_stmt);

                    header("Location: manage_employees.php");
                    exit();
                }

                else {
                    error_log(mysqli_error($conn));
                    $message = "Unable to update employee. Please try again.";
                }

                mysqli_stmt_close($update_stmt);
            }

            mysqli_stmt_close($check_stmt);
        }
    }
}

catch (mysqli_sql_exception $e) {
    error_log($e->getMessage());

    $_SESSION['employee_message'] =
        "Unable to process employee information. Please try again.";

    $_SESSION['employee_message_type'] = "danger";

    header("Location: manage_employees.php");
    exit();
}
?>


<!DOCTYPE html>
<html>
    <head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit Employee</title>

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

        <h1 class="h3 mb-3">Edit Employee</h1>
        <p class="text-muted">
          View and update employee profile information.
        </p>

        <?php if (!empty($message)){ ?>
                    <div class="alert alert-danger" role="alert">
                        <?php echo htmlspecialchars($message); ?>
                    </div>

        <?php } ?>

        <form method="POST">
                    <input type="hidden"
                        name="csrf_token"
                        value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

                    <div class="mb-3">
            <label for="full_name" class="form-label">Full Name</label>
            
                        <input type="text"
                            class="form-control"
                            id="full_name"
                            name="full_name"
                            value="<?php echo htmlspecialchars($full_name); ?>"
                            required>

</div>
    <div class="mb-3">
            <label  for="email" class="form-label">Email</label><br>
            <input type="email"
            class="form-control"
            id="email"
            name="email"
            value="<?php echo htmlspecialchars($email); ?>"
                            required>

                    </div>

            <div class="mb-4">

            <label for="phone" class="form-label">Phone Number</label>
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

                    <button type="submit" class="btn btn-primary w-100">
                        Update Employee
                    </button>



        </form>

         <div class="mt-3 text-center">

        <a href = "manage_employees.php">Back to Manage Employees</a>

              </div>

            </div>
        </div>
</main>


    </body>
</html>









